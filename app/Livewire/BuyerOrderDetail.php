<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderDispute;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class BuyerOrderDetail extends Component
{
    public Order $order;

    public bool $showDisputeForm = false;
    public string $disputeReason = '';

    public function mount(Order $order): void
    {
        abort_if($order->buyer_id !== Auth::id(), 403);
        $this->order = $order->load(['items.product.seller.user', 'items.seller.user', 'buyer', 'dispute', 'rider']);
    }

    public function refresh(): void
    {
        $this->order = $this->order->fresh(['items.product.seller.user', 'items.seller.user', 'buyer', 'dispute', 'rider']);
    }

    /**
     * The buyer cancels a pending/confirmed order: stock goes back (to the
     * variant when it was one). Runs here, in the web session — the page used
     * to call the token-only mobile API, so cancelling always failed.
     */
    public function cancelOrder(): void
    {
        $order = Order::with('items.product', 'items.variant')->find($this->order->id);

        if (! $order || $order->buyer_id !== Auth::id() || ! in_array($order->status, ['pending', 'confirmed'], true)) {
            $this->dispatch('toast', message: __('buyer.order_cancel_failed'), type: 'error');
            return;
        }

        DB::transaction(function () use ($order) {
            // Re-check inside the transaction so a double tap can't restock twice.
            $updated = Order::whereKey($order->id)->whereIn('status', ['pending', 'confirmed'])->update(['status' => 'cancelled']);
            if ($updated === 0) {
                return;
            }
            foreach ($order->items as $item) {
                $item->variant_id ? $item->variant?->increment('stock', $item->qty) : $item->product?->increment('stock', $item->qty);
            }
        });

        AuditService::log('order.cancelled_by_buyer', "Buyer cancelled order {$order->order_number}.", $order);
        $this->refresh();
        $this->dispatch('toast', message: __('buyer.order_cancelled_success'), type: 'success');
    }

    public function canFileDispute(): bool
    {
        return in_array($this->order->status, ['completed', 'cancelled'])
            && ! $this->order->dispute;
    }

    public function openDisputeForm(): void
    {
        $this->showDisputeForm = true;
        $this->disputeReason = '';
    }

    public function cancelDisputeForm(): void
    {
        $this->showDisputeForm = false;
        $this->disputeReason = '';
    }

    public function fileDispute(): void
    {
        abort_unless($this->canFileDispute(), 403);

        $this->validate([
            'disputeReason' => 'required|string|min:10|max:500',
        ]);

        OrderDispute::create([
            'order_id' => $this->order->id,
            'raised_by' => Auth::id(),
            'reason' => $this->disputeReason,
        ]);

        AuditService::log(
            'order.dispute_filed',
            "Buyer filed a dispute on order {$this->order->order_number}",
            $this->order,
            ['reason' => $this->disputeReason]
        );

        $this->showDisputeForm = false;
        $this->disputeReason = '';
        $this->order = $this->order->fresh(['items.product.seller.user', 'items.seller.user', 'buyer', 'dispute', 'rider']);

        $this->dispatch('toast', message: __('disputes.filed_toast'), type: 'success');
    }

    public function render()
    {
        return view('livewire.buyer-order-detail', [
            'eta' => $this->order->estimatedArrival(),
        ]);
    }
}
