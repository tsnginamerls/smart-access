<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BuyerOrders extends Component
{
    use WithPagination;

    // URL-bound so the My Profile page's order shortcuts can deep-link
    // straight to a tab (e.g. /orders?filter=to_receive). One of
    // Order::BUYER_TABS; older raw-status links are mapped in mount().
    #[Url(except: 'all')]
    public string $filter = 'all';

    /** Re-render after a product is rated, so a fully reviewed order leaves "To Review". */
    #[On('review-saved')]
    public function refreshAfterReview(): void
    {
    }

    public function mount(): void
    {
        $this->filter = $this->normalize($this->filter);
    }

    public function updatedFilter(): void
    {
        $this->filter = $this->normalize($this->filter);
        $this->resetPage();
    }

    private function normalize(string $filter): string
    {
        $filter = Order::LEGACY_BUYER_FILTERS[$filter] ?? $filter;

        return in_array($filter, Order::BUYER_TABS, true) ? $filter : 'all';
    }

    public function render()
    {
        $orders = Order::with(['items.product', 'items.seller.user'])
            ->where('buyer_id', Auth::id())
            ->inBuyerTab($this->filter)
            ->latest()
            ->paginate(10);
        // Every order here is the signed-in buyer's own — no query needed.
        $orders->getCollection()->each->setRelation('buyer', Auth::user());

        $counts = self::tabCounts(Auth::id());

        return view('livewire.buyer-orders', compact('orders', 'counts'));
    }

    /**
     * Order count per tab for one buyer — also used for the profile hub's
     * shortcut badges, so both always agree.
     *
     * @return array<string, int>
     */
    public static function tabCounts(int $buyerId): array
    {
        // One query: each tab's count is a sub-select built from the same
        // inBuyerTab() scope the list uses (was one query per tab).
        $query = DB::query();
        foreach (Order::BUYER_TABS as $tab) {
            $query->selectSub(Order::where('buyer_id', $buyerId)->inBuyerTab($tab)->selectRaw('count(*)'), $tab);
        }
        $row = (array) $query->first();

        return collect(Order::BUYER_TABS)->mapWithKeys(fn (string $tab) => [$tab => (int) ($row[$tab] ?? 0)])->all();
    }
}
