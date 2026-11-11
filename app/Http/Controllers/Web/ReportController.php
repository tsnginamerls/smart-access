<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use App\Services\Inventory;
use App\Services\SalesReport;
use App\Services\SellerMonthlyReport;
use App\Support\ReportPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Printable, PDF and CSV versions of the Reports pages (and the admin
 * Inventory records). Takes the same query parameters the pages keep in
 * their URL (type, period, town, seller, product, status), so what's
 * printed or downloaded is exactly the report on screen.
 */
class ReportController extends Controller
{
    public function adminPrint(Request $request)
    {
        [$report, $table, $label, $meta] = $this->adminReport($request);

        return view('reports.print', [
            'title' => __('reports.title_' . $table['type'], [], 'en'),
            'periodLabel' => $label,
            'meta' => $meta,
            'summary' => $report->summary(),
            'table' => $table,
            'loc' => 'en',
            'admin' => true,
        ]);
    }

    public function adminExport(Request $request): StreamedResponse
    {
        [, $table, $label] = $this->adminReport($request);
        AuditService::log('report.exported', "Admin exported the {$table['type']} report ({$label})");

        return $this->csv($table, __('reports.title_' . $table['type'], [], 'en'), $label, 'en');
    }

    public function adminPdf(Request $request)
    {
        [$report, $table, $label, $meta] = $this->adminReport($request);
        AuditService::log('report.exported', "Admin downloaded the {$table['type']} report as PDF ({$label})");

        return $this->pdf(__('reports.title_' . $table['type'], [], 'en'), $label, $meta, $report->summary(), $table, 'en', true);
    }

    public function sellerPrint(Request $request)
    {
        [$report, $table, $label, $meta] = $this->sellerReport($request);

        return view('reports.print', [
            'title' => __('reports.title_' . $table['type']),
            'periodLabel' => $label,
            'meta' => $meta,
            'summary' => $report->summary(),
            'table' => $table,
            'loc' => null,
            'admin' => false,
        ]);
    }

    public function sellerExport(Request $request): StreamedResponse
    {
        [, $table, $label] = $this->sellerReport($request);

        return $this->csv($table, __('reports.title_' . $table['type']), $label, null);
    }

    public function sellerPdf(Request $request)
    {
        [$report, $table, $label, $meta] = $this->sellerReport($request);

        return $this->pdf(__('reports.title_' . $table['type']), $label, $meta, $report->summary(), $table, null, false);
    }

    /**
     * The seller's printable monthly report: that month's analytics, every
     * product, orders, reviews and commission (SellerMonthlyReport). Sellers
     * only — the route sits in the seller group.
     */
    public function sellerMonthly(Request $request)
    {
        $seller = $request->user()->seller;
        $month = (string) $request->query('month', now()->format('Y-m'));

        if (! SellerMonthlyReport::parseMonth($month)) {
            return redirect()->route('seller.reports.monthly', ['month' => now()->format('Y-m')]);
        }

        return view('reports.seller-monthly', ['r' => (new SellerMonthlyReport($seller, $month))->build()]);
    }

    /** Admin → Inventory (seller verification & accreditation records), printable. */
    public function inventoryPrint(Request $request)
    {
        $records = Inventory::sellerRecords($request->query('status', 'all'), $request->query('municipality'), $request->query('search'));

        return view('reports.inventory-print', [
            'records' => $records,
            'status' => $request->query('status', 'all'),
            'municipality' => in_array($request->query('municipality'), Seller::MUNICIPALITIES, true) ? $request->query('municipality') : null,
        ]);
    }

    private function adminReport(Request $request): array
    {
        [$start, $end, $label] = $this->period($request, 'en');
        $seller = $request->integer('seller_id') ? Seller::find($request->integer('seller_id')) : null;
        $town = in_array($request->query('municipality'), Seller::MUNICIPALITIES, true) ? $request->query('municipality') : null;

        [$product, $status] = $this->filters($request, null);

        $report = new SalesReport($start, $end, $seller, $town, $product?->id, $status);
        $type = (string) $request->query('type', 'sales');
        $table = $report->table($seller && $type === 'sellers' ? 'sales' : $type, admin: true);

        $meta = collect([$town ?? 'All towns', $seller?->business_name ?? 'All sellers'])
            ->merge($this->filterLabels($product, $status, $table['type'], 'en'))
            ->implode(' · ');

        return [$report, $table, $label, $meta];
    }

    private function sellerReport(Request $request): array
    {
        $seller = $request->user()->seller;
        [$start, $end, $label] = $this->period($request, null);
        [$product, $status] = $this->filters($request, $seller);

        $report = new SalesReport($start, $end, $seller, null, $product?->id, $status);
        $table = $report->table((string) $request->query('type', 'sales'), admin: false);
        $meta = collect([$seller->business_name . ($seller->municipality ? ' · ' . $seller->municipality : '')])
            ->merge($this->filterLabels($product, $status, $table['type'], null))
            ->implode(' · ');

        return [$report, $table, $label, $meta];
    }

    /**
     * The product and order-status filters from the query string. A seller
     * can only filter by their own products.
     *
     * @return array{0: ?Product, 1: ?string}
     */
    private function filters(Request $request, ?Seller $owner): array
    {
        $product = $request->integer('product_id')
            ? Product::withTrashed()->when($owner, fn ($q) => $q->where('seller_id', $owner->id))->find($request->integer('product_id'))
            : null;
        $status = in_array($request->query('status'), SalesReport::ORDER_STATUSES, true) ? $request->query('status') : null;

        return [$product, $status];
    }

    private function filterLabels(?Product $product, ?string $status, string $type, ?string $loc): array
    {
        return array_values(array_filter([
            $product ? __('reports.filter_product', [], $loc) . ': ' . $product->localized_name : null,
            $status && in_array($type, SalesReport::STATUS_FILTERED, true) ? __('reports.filter_status', [], $loc) . ': ' . __('buyer.status_' . $status, [], $loc) : null,
        ]));
    }

    /** The report as an A4 landscape PDF (dompdf — plain tables, inline styles). */
    private function pdf(string $title, string $periodLabel, ?string $meta, array $summary, array $table, ?string $loc, bool $admin)
    {
        $html = view('reports.pdf', compact('title', 'periodLabel', 'meta', 'summary', 'table', 'loc', 'admin'))->render();

        return Pdf::loadHTML($html)->setPaper('a4', 'landscape')
            ->download(str($title)->slug() . '-' . now()->format('Y-m-d') . '.pdf');
    }

    private function period(Request $request, ?string $locale): array
    {
        return ReportPeriod::resolve(
            (string) $request->query('period', 'this_month'),
            $request->query('from'),
            $request->query('to'),
            $locale,
        );
    }

    /** The report table as CSV (opens in Excel), with a title and period line on top. */
    private function csv(array $table, string $title, string $periodLabel, ?string $loc): StreamedResponse
    {
        $site = SiteSetting::current()->site_name;
        $filename = str($title)->slug() . '-' . now()->format('Y-m-d') . '.csv';

        return Response::streamDownload(function () use ($table, $title, $periodLabel, $loc, $site) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₱ and Bisaya names correctly
            fputcsv($out, ["{$site} — {$title}"]);
            fputcsv($out, [__('reports.period', [], $loc), $periodLabel]);
            fputcsv($out, []);

            $labels = ['order_number' => 'col_order'];
            fputcsv($out, array_map(fn ($key) => __('reports.' . ($labels[$key] ?? 'col_' . $key), [], $loc), array_keys($table['columns'])));

            foreach ($table['rows'] as $row) {
                fputcsv($out, array_map(fn ($key, $kind) => $this->csvValue($kind, $row[$key], $loc), array_keys($table['columns']), $table['columns']));
            }

            fputcsv($out, array_map(
                fn ($key) => $key === array_key_first($table['columns']) ? __('reports.total', [], $loc) : ($table['totals'][$key] ?? ''),
                array_keys($table['columns'])
            ));
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvValue(string $kind, mixed $value, ?string $loc): string|int|float
    {
        return match ($kind) {
            'money' => round((float) $value, 2),
            'int' => (int) $value,
            'date' => $value?->format('Y-m-d') ?? '',
            'datetime' => $value?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '',
            'payment' => __('reports.payment_' . $value, [], $loc),
            'fulfillment' => __('reports.fulfillment_' . $value, [], $loc),
            'status' => __('buyer.status_' . $value, [], $loc),
            default => (string) $value,
        };
    }
}
