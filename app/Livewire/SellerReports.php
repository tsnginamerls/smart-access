<?php

namespace App\Livewire;

use App\Livewire\Concerns\BuildsReports;
use App\Services\Commission;
use App\Services\SalesReport;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The seller's Reports page (/seller/reports): sales, earnings, product and
 * order-status reports for any period, with the commission they owe — and
 * Print / Download CSV for the same report (ReportController).
 */
class SellerReports extends Component
{
    use BuildsReports;

    public function render()
    {
        $seller = Auth::user()->seller;
        [$start, $end, $label] = $this->resolvePeriod(null);
        $productId = $this->productId && $seller->products()->withTrashed()->whereKey($this->productId)->exists() ? $this->productId : null;
        $report = new SalesReport($start, $end, $seller, null, $productId, $this->status ?: null);
        $ledger = Commission::ledger(null, null, $seller)->first();

        return view('livewire.seller-reports', [
            'summary' => $report->summary(),
            'table' => $report->table($this->type, admin: false),
            'periodLabel' => $label,
            'commission' => [
                'rate' => Commission::rateFor($seller),
                'earned_all' => $ledger['earned_all'] ?? 0.0,
                'settled_all' => $ledger['settled_all'] ?? 0.0,
                'balance' => $ledger['balance'] ?? 0.0,
            ],
            'params' => $this->reportParams(),
            'productOptions' => $seller->products()->withTrashed()->orderBy('name_en')->get(['id', 'name_en', 'name_bisaya']),
        ]);
    }
}
