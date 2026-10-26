<?php

namespace App\Livewire;

use App\Models\CommissionSettlement;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use App\Services\Commission;
use App\Support\ReportPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin → Commission: the default rate, per-seller rates, the commission
 * ledger (earned on completed orders, settled, balance) and settlements.
 * All figures come from App\Services\Commission.
 */
class AdminCommission extends Component
{
    #[Url(except: 'this_month')]
    public string $period = 'this_month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public string $defaultRate = '';

    // Per-seller rate form
    public string $rateSellerId = '';
    public string $sellerRate = '';

    // Settlement form
    public ?int $settlingSellerId = null;
    public string $amount = '';
    public string $method = 'cash';
    public string $reference = '';
    public string $notes = '';
    public string $settledOn = '';

    public function mount(): void
    {
        $this->defaultRate = rtrim(rtrim(number_format(Commission::defaultRate(), 2, '.', ''), '0'), '.');
    }

    public function saveDefaultRate(): void
    {
        $this->validate(['defaultRate' => 'required|numeric|min:0|max:' . Commission::MAX_RATE]);

        $old = Commission::defaultRate();
        SiteSetting::current()->update(['commission_rate' => round((float) $this->defaultRate, 2)]);

        AuditService::log('commission.default_rate', "Default commission rate changed from {$old}% to {$this->defaultRate}% (applies to new orders)");
        $this->dispatch('toast', message: "Default commission set to {$this->defaultRate}%. It applies to orders placed from now on.", type: 'success');
    }

    public function saveSellerRate(): void
    {
        $this->validate([
            'rateSellerId' => 'required|exists:sellers,id',
            'sellerRate' => 'required|numeric|min:0|max:' . Commission::MAX_RATE,
        ], ['rateSellerId.required' => 'Choose a seller.']);

        $seller = Seller::findOrFail($this->rateSellerId);
        $seller->forceFill(['commission_rate' => round((float) $this->sellerRate, 2)])->save();

        AuditService::log('commission.seller_rate', "Commission rate for {$seller->business_name} (#{$seller->id}) set to {$this->sellerRate}%", $seller);
        $this->dispatch('toast', message: "{$seller->business_name}: {$this->sellerRate}% from now on.", type: 'success');
        $this->reset('rateSellerId', 'sellerRate');
    }

    public function clearSellerRate(int $sellerId): void
    {
        $seller = Seller::findOrFail($sellerId);
        $seller->forceFill(['commission_rate' => null])->save();

        AuditService::log('commission.seller_rate_cleared', "Commission rate for {$seller->business_name} (#{$seller->id}) reset to the default", $seller);
        $this->dispatch('toast', message: "{$seller->business_name} now uses the default rate.", type: 'success');
    }

    public function startSettlement(int $sellerId, float $balance): void
    {
        $this->resetErrorBag();
        $this->settlingSellerId = $sellerId;
        $this->amount = $balance > 0 ? number_format($balance, 2, '.', '') : '';
        $this->method = 'cash';
        $this->reference = '';
        $this->notes = '';
        $this->settledOn = now()->toDateString();
    }

    public function saveSettlement(): void
    {
        $this->validate([
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'method' => 'required|in:' . implode(',', array_keys(CommissionSettlement::METHODS)),
            'settledOn' => 'required|date|before_or_equal:today',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $seller = Seller::findOrFail($this->settlingSellerId);
        Commission::recordSettlement($seller, (float) $this->amount, $this->method, Carbon::parse($this->settledOn), $this->reference ?: null, $this->notes ?: null, Auth::user());

        $this->settlingSellerId = null;
        $this->dispatch('toast', message: 'Settlement recorded for ' . $seller->business_name . '.', type: 'success');
    }

    public function applyToPast(): void
    {
        $count = Commission::applyToPastItems(Auth::user());
        $this->dispatch('toast', message: "Applied current rates to {$count} older order item(s).", type: 'success');
    }

    public function exportCsv()
    {
        [$start, $end, $label] = $this->range();
        $rows = Commission::ledger($start, $end);

        return Response::streamDownload(function () use ($rows, $label) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Commission ledger', $label]);
            fputcsv($out, ['Seller', 'Town', 'Rate %', 'Orders', 'Gross sales', 'Commission', 'Seller net', 'Settled (period)', 'Earned (all time)', 'Settled (all time)', 'Balance']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['seller']->business_name, $r['seller']->municipality, $r['rate'], $r['orders'], $r['gross'], $r['commission'], $r['net'], $r['settled'], $r['earned_all'], $r['settled_all'], $r['balance']]);
            }
            fclose($out);
        }, 'commission-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    /** [start, end, label] for the chosen period. */
    private function range(): array
    {
        return ReportPeriod::resolve($this->period, $this->from, $this->to);
    }

    public function render()
    {
        [$start, $end, $label] = $this->range();
        $ledger = Commission::ledger($start, $end);

        return view('livewire.admin-commission', [
            'ledger' => $ledger,
            'periodLabel' => $label,
            'totals' => [
                'gross' => $ledger->sum('gross'),
                'commission' => $ledger->sum('commission'),
                'settled' => $ledger->sum('settled'),
                'balance' => $ledger->sum('balance'),
            ],
            'overrides' => Seller::whereNotNull('commission_rate')->orderBy('business_name')->get(),
            'sellerOptions' => Seller::where('lgu_verified', true)->orderBy('business_name')->get(['id', 'business_name']),
            'settlements' => CommissionSettlement::with(['seller', 'recorder'])->latest('settled_on')->latest('id')->take(15)->get(),
            'withoutRate' => Commission::itemsWithoutRate(),
            'settlingSeller' => $this->settlingSellerId ? Seller::find($this->settlingSellerId) : null,
        ]);
    }
}
