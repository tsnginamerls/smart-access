<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\CommissionRate;
use App\Models\CommissionSettlement;
use App\Models\Seller;
use App\Services\Commission;
use App\Support\ReportPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin → Commission, in two tabs ($tab, URL-bound):
 *   earnings — the commission ledger (earned on completed orders, settled,
 *              balance) and settlements: what the admin checks most, so first;
 *   rates    — dated commission rates (default, per category, per seller)
 *              with their change history.
 * All figures come from App\Services\Commission.
 */
class AdminCommission extends Component
{
    public const TABS = ['earnings', 'rates'];

    #[Url(except: 'earnings')]
    public string $tab = 'earnings';

    #[Url(except: 'this_month')]
    public string $period = 'this_month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    // Rate form — every change is a dated row (App\Models\CommissionRate).
    public string $rateScope = 'default';
    public string $rateTargetId = '';
    public string $rateValue = '';
    public string $rateEffectiveFrom = '';
    public string $rateNote = '';

    // Settlement form
    public ?int $settlingSellerId = null;
    public string $amount = '';
    public string $method = 'cash';
    public string $reference = '';
    public string $notes = '';
    public string $settledOn = '';

    public function mount(): void
    {
        $this->rateEffectiveFrom = now()->toDateString();
    }

    public function updatedRateScope(): void
    {
        $this->rateTargetId = '';
        $this->resetErrorBag();
    }

    public function saveRate(): void
    {
        $this->validate([
            'rateScope' => 'required|in:' . implode(',', array_keys(CommissionRate::SCOPES)),
            'rateTargetId' => match ($this->rateScope) {
                'category' => 'required|exists:categories,id',
                'seller' => 'required|exists:sellers,id',
                default => 'nullable',
            },
            'rateValue' => ($this->rateScope === 'default' ? 'required' : 'nullable') . '|numeric|min:0|max:' . Commission::MAX_RATE,
            'rateEffectiveFrom' => 'required|date|after_or_equal:today',
            'rateNote' => 'required|string|min:5|max:255',
        ], [
            'rateTargetId.required' => $this->rateScope === 'category' ? 'Choose a category.' : 'Choose a seller.',
            'rateEffectiveFrom.after_or_equal' => 'A new rate can start today or later — past orders keep their rate.',
            'rateNote.required' => 'Say why the rate changes (it is kept in the history).',
        ]);

        $rate = $this->rateValue === '' ? null : (float) $this->rateValue;
        $row = Commission::setRate(
            $this->rateScope,
            $this->rateScope === 'default' ? null : (int) $this->rateTargetId,
            $rate,
            Carbon::parse($this->rateEffectiveFrom),
            trim($this->rateNote),
            Auth::user()
        );

        $when = $row->effective_from->isToday() ? 'from today' : 'from ' . $row->effective_from->format('M j, Y');
        $this->dispatch('toast', message: $row->targetLabel() . ': ' . ($rate === null ? 'override removed' : "{$rate}%") . " {$when}.", type: 'success');
        $this->reset('rateTargetId', 'rateValue', 'rateNote');
        $this->rateEffectiveFrom = now()->toDateString();
    }

    /** Ends a category/seller override from today (a NULL-rate row). */
    public function removeOverride(string $scope, int $targetId): void
    {
        abort_unless(in_array($scope, ['category', 'seller'], true), 422);

        $row = Commission::setRate($scope, $targetId, null, now(), 'Override removed', Auth::user());
        $this->dispatch('toast', message: $row->targetLabel() . ' now uses the next rate.', type: 'success');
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

    /**
     * Category and seller overrides in effect today (newest row per target
     * that has started, with a rate), plus sellers whose rate predates the
     * history table.
     */
    private function activeOverrides()
    {
        $today = now()->toDateString();
        $started = CommissionRate::with('category', 'seller')->whereIn('scope', ['category', 'seller'])
            ->whereDate('effective_from', '<=', $today)->orderByDesc('effective_from')->orderByDesc('id')->get();

        $current = $started->unique(fn ($r) => $r->scope . ':' . ($r->category_id ?? $r->seller_id))->filter(fn ($r) => $r->rate !== null);

        $withRows = $started->where('scope', 'seller')->pluck('seller_id')->all();
        $legacy = Seller::whereNotNull('commission_rate')->whereNotIn('id', $withRows)->get()
            ->map(fn ($s) => (new CommissionRate(['scope' => 'seller', 'seller_id' => $s->id, 'rate' => $s->commission_rate]))->setRelation('seller', $s));

        return $current->concat($legacy)->sortBy(fn ($r) => $r->scope . $r->targetLabel())->values();
    }

    /** [start, end, label] for the chosen period. */
    private function range(): array
    {
        return ReportPeriod::resolve($this->period, $this->from, $this->to);
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'earnings';
        }
        $this->settlingSellerId = null;
    }

    public function render()
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'earnings';
        }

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
            'currentDefault' => Commission::defaultRate(),
            'activeOverrides' => $this->activeOverrides(),
            'scheduled' => CommissionRate::with('category', 'seller')->whereDate('effective_from', '>', now()->toDateString())->orderBy('effective_from')->get(),
            'history' => CommissionRate::with('category', 'seller', 'creator')->latest('effective_from')->latest('id')->take(30)->get(),
            'categoryOptions' => Category::ordered()->get(['id', 'name_en']),
            'sellerOptions' => Seller::where('lgu_verified', true)->orderBy('business_name')->get(['id', 'business_name']),
            'settlements' => CommissionSettlement::with(['seller', 'recorder'])->latest('settled_on')->latest('id')->take(15)->get(),
            'withoutRate' => Commission::itemsWithoutRate(),
            'settlingSeller' => $this->settlingSellerId ? Seller::find($this->settlingSellerId) : null,
        ]);
    }
}
