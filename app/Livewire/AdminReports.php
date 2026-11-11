<?php

namespace App\Livewire;

use App\Livewire\Concerns\BuildsReports;
use App\Models\Seller;
use App\Services\SalesReport;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin → Reports: marketplace sales, earnings (with commission), product,
 * order-status and seller-performance reports for any period, optionally for
 * one town or one seller — on screen, printable and as CSV (ReportController).
 */
class AdminReports extends Component
{
    use BuildsReports;

    #[Url(except: '')]
    public string $municipality = '';

    #[Url(except: 0)]
    public int $sellerId = 0;

    /** A product filter belongs to one seller. */
    public function updatedSellerId(): void
    {
        $this->productId = 0;
    }

    public function render()
    {
        [$start, $end, $label] = $this->resolvePeriod('en');
        $seller = $this->sellerId ? Seller::find($this->sellerId) : null;
        $report = new SalesReport($start, $end, $seller, $this->municipality ?: null, $this->productId ?: null, $this->status ?: null);
        $type = $seller && $this->type === 'sellers' ? 'sales' : $this->type;

        $orderStatus = $report->orderStatusRows();

        return view('livewire.admin-reports', [
            'summary' => $report->summary(),
            'table' => $report->table($type, admin: true),
            'cancellationRate' => SalesReport::cancellationRate($orderStatus),
            'periodLabel' => $label,
            'sellerOptions' => Seller::whereNotNull('business_name')->orderBy('business_name')->get(['id', 'business_name']),
            'productOptions' => $seller ? $seller->products()->withTrashed()->orderBy('name_en')->get(['id', 'name_en', 'name_bisaya']) : collect(),
            'params' => $this->reportParams(['municipality' => $this->municipality, 'seller_id' => $this->sellerId ?: null]),
        ]);
    }
}
