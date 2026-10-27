<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductView;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The seller's printable monthly report (/seller/reports/monthly?month=YYYY-MM):
 * one month's analytics, every product with that month's figures, orders,
 * reviews and commission — on one page to print or save as PDF. Sellers only.
 *
 * Built from the same services as the rest of the site so the numbers agree:
 * SalesReport (completed orders dated by completion, gross/commission/net),
 * SellerReputation and ProductFeedback, Commission.
 */
class SellerMonthlyReport
{
    public readonly Carbon $start;
    public readonly Carbon $end;

    public function __construct(private Seller $seller, ?string $month = null)
    {
        $first = self::parseMonth($month) ?? now()->startOfMonth();
        $this->start = $first->copy()->startOfMonth();
        // The current month runs to "now", never into the future.
        $this->end = $first->isSameMonth(now()) ? now() : $first->copy()->endOfMonth();
    }

    /** "2026-10" → first moment of that month; null for anything else or a future month. */
    public static function parseMonth(?string $month): ?Carbon
    {
        if (! is_string($month) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return null;
        }
        $date = Carbon::createFromFormat('!Y-m', $month, config('app.timezone'));

        return $date->greaterThan(now()) ? null : $date->startOfMonth();
    }

    /**
     * Months the seller can print, newest first: from the month they joined
     * (at most 24 back) to this month.
     *
     * @return array<string, string> "2026-10" => "October 2026"
     */
    public static function availableMonths(Seller $seller): array
    {
        $cursor = now()->startOfMonth();
        $oldest = max($seller->created_at->copy()->startOfMonth(), now()->startOfMonth()->subMonths(23));
        $months = [];
        while ($cursor >= $oldest) {
            $months[$cursor->format('Y-m')] = $cursor->translatedFormat('F Y');
            $cursor->subMonth();
        }

        return $months;
    }

    public function build(): array
    {
        $report = new SalesReport($this->start, $this->end, $this->seller);
        $previousStart = $this->start->copy()->subMonth();
        $previous = (new SalesReport($previousStart, $previousStart->copy()->endOfMonth(), $this->seller))->summary();
        $summary = $report->summary();
        $sales = $report->sales();

        $buyers = $sales->pluck('order.buyer_id')->filter()->unique();
        $statusRows = $report->orderStatusRows();
        $finished = $statusRows->whereIn('status', ['completed', 'cancelled'])->sum('orders');

        return [
            'seller' => $this->seller,
            'month' => $this->start->translatedFormat('F Y'),
            'start' => $this->start,
            'end' => $this->end,
            'summary' => $summary,
            'changes' => [
                'gross' => $this->change($summary['gross'], $previous['gross']),
                'orders' => $this->change($summary['orders'], $previous['orders']),
                'units' => $this->change($summary['units'], $previous['units']),
            ],
            'customers' => $buyers->count(),
            'completion_rate' => $finished ? (int) round($statusRows->firstWhere('status', 'completed')['orders'] / $finished * 100) : null,
            'daily' => $report->dailyRows()->sortBy('date')->values(),
            'status' => $statusRows,
            'products' => $this->products($sales),
            'reviews' => $this->reviews(),
            'reputation' => SellerReputation::for($this->seller)->summary(),
            'commission' => [
                'rate' => Commission::rateFor($this->seller),
                'month' => $summary['commission'],
                'balance' => Commission::ledger(null, null, $this->seller)->first()['balance'] ?? 0.0,
            ],
        ];
    }

    /** % change from last month; null when last month had nothing to compare with. */
    private function change(float|int $now, float|int $before): ?int
    {
        return $before > 0 ? (int) round(($now - $before) / $before * 100) : null;
    }

    /** Every product of the seller with this month's figures, best sellers first. */
    private function products(Collection $sales): Collection
    {
        $products = Product::where('seller_id', $this->seller->id)->with('category')->get();
        $bySale = $sales->groupBy('product_id');

        $views = ProductView::query()
            ->whereIn('product_id', $products->pluck('id'))
            ->whereBetween('viewed_at', [$this->start, $this->end])
            ->selectRaw('product_id, COUNT(*) as c')
            ->groupBy('product_id')
            ->pluck('c', 'product_id');

        $ratings = Review::query()
            ->where('approved', true)
            ->whereIn('product_id', $products->pluck('id'))
            ->get(['product_id', 'rating'])
            ->groupBy('product_id');

        return $products->map(function (Product $p) use ($bySale, $views, $ratings) {
            $items = $bySale[$p->id] ?? collect();
            $reviews = $ratings[$p->id] ?? collect();

            return [
                'product' => $p,
                'status' => match (true) {
                    ! $p->active => 'inactive',
                    $p->listing_status !== 'approved' => $p->listing_status,
                    $p->isHiddenByFeedback() => 'hidden_feedback',
                    default => 'live',
                },
                'units' => (int) $items->sum('qty'),
                'gross' => round((float) $items->sum('subtotal'), 2),
                'net' => round((float) $items->sum('subtotal') - (float) $items->sum('commission_amount'), 2),
                'views' => (int) ($views[$p->id] ?? 0),
                'rating' => $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : null,
                'reviews' => $reviews->count(),
            ];
        })->sort(fn ($a, $b) => [$b['gross'], $b['units'], $a['product']->name_en] <=> [$a['gross'], $a['units'], $b['product']->name_en])->values();
    }

    /** Reviews written this month on the seller's products. */
    private function reviews(): array
    {
        $reviews = Review::with(['product' => fn ($q) => $q->withTrashed(), 'user:id,name'])
            ->where('approved', true)
            ->whereHas('product', fn ($q) => $q->withTrashed()->where('seller_id', $this->seller->id))
            ->whereBetween('created_at', [$this->start, $this->end])
            ->latest()
            ->get();

        $distribution = [];
        foreach ([5, 4, 3, 2, 1] as $stars) {
            $distribution[$stars] = $reviews->where('rating', $stars)->count();
        }

        return [
            'count' => $reviews->count(),
            'average' => $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : null,
            'distribution' => $distribution,
            'list' => $reviews,
        ];
    }
}
