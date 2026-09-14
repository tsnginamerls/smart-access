<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SmsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SellerOrders extends Component
{
    use WithPagination;

    public string $filter = 'pending';

    public ?int   $confirmingOrderId = null;
    public string $otpInput          = '';

    public function updateStatus(int $itemId, string $status): void
    {
        $item = OrderItem::where('id', $itemId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail();

        $item->update(['seller_status' => $status]);
        $this->propagateOrderStatus($item->order_id);
    }

    public function markReady(int $itemId): void
    {
        $item = OrderItem::with(['order.buyer'])
            ->where('id', $itemId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail();

        $item->update(['seller_status' => 'ready']);

        $order = $item->order;
        if (! $order) {
            $this->dispatch('toast', message: 'That order no longer exists.', type: 'error');
            return;
        }
        $this->propagateOrderStatus($order->id);
        $order->refresh();

        // Delivery-simulation orders skip the pickup OTP entirely — they
        // wait for a rider assignment instead (see assignRider() below).
        if ($order->status === 'ready' && $order->isDelivery()) {
            $autoRider = $this->findSoleEligibleRider();

            if ($autoRider) {
                $this->doAssignRider($order, $autoRider, auto: true);
                return;
            }

            $this->dispatch('toast', message: 'Item marked ready — assign a rider to start the delivery.', type: 'success');
            return;
        }

        if ($order->status === 'ready' && ! $order->delivery_otp) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $order->update([
                'delivery_otp'            => $otp,
                'delivery_otp_expires_at' => now()->addHours(24),
            ]);

            $buyer = $order->buyer;
            if ($buyer?->phone) {
                $msg = "Smart Market: Your order {$order->order_number} is READY for pickup. "
                     . "Your pickup OTP is: {$otp}. Show this to the seller to confirm delivery. "
                     . "Valid for 24 hours.";
                app(SmsService::class)->send($buyer->phone, $msg);
            }

            AuditService::log(
                'order.ready',
                "Order {$order->order_number} marked ready; delivery OTP sent to buyer.",
                $order
            );

            $this->dispatch('toast', message: "Order ready — OTP sent to buyer's phone.", type: 'success');
            return;
        }

        $this->dispatch('toast', message: "Item marked ready.", type: 'success');
    }

    /**
     * Assign a rider to a delivery-simulation order (panel feedback items
     * 10-11). Only relevant when fulfillment_method === 'delivery' — the
     * pickup+OTP flow above is completely separate and untouched.
     */
    public function assignRider(int $orderId, int $riderId): void
    {
        $order = OrderItem::where('order_id', $orderId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail()
            ->order;

        if (! $order || ! $order->isDelivery()) {
            $this->dispatch('toast', message: 'This order is not a delivery order.', type: 'error');
            return;
        }

        $rider = User::find($riderId);
        if (! $rider || ! $rider->isRider()) {
            $this->dispatch('toast', message: 'That account is not an active rider.', type: 'error');
            return;
        }

        $this->doAssignRider($order, $rider);
    }

    private function doAssignRider(Order $order, User $rider, bool $auto = false): void
    {
        $order->update(['rider_id' => $rider->id, 'delivery_status' => 'assigned']);

        AuditService::log(
            $auto ? 'order.rider_auto_assigned' : 'order.rider_assigned',
            ($auto ? "Rider {$rider->name} auto-assigned (only one available)" : "Rider {$rider->name} assigned")
                . " to order {$order->order_number}.",
            $order
        );

        $buyer = $order->buyer;
        if ($buyer?->phone) {
            app(SmsService::class)->send(
                $buyer->phone,
                "Your Smart Market order #{$order->order_number} is ready and has been assigned to a rider for delivery."
            );
        }

        $this->dispatch(
            'toast',
            message: $auto
                ? "Item marked ready — {$rider->name} was the only available rider, so they were assigned automatically."
                : "Rider assigned to order #{$order->order_number}.",
            type: 'success'
        );
    }

    /**
     * If exactly one rider clearly qualifies for the seller's next delivery
     * order, skip the manual assignment step entirely. Prefers a rider who's
     * both available and in the seller's own municipality; if none match
     * that (or the seller hasn't set one), falls back to "exactly one
     * available rider system-wide". Returns null — meaning "let the seller
     * pick manually" — the moment there's any real choice to make (zero or
     * multiple candidates either way).
     */
    private function findSoleEligibleRider(): ?User
    {
        $sellerMunicipality = Auth::user()->seller->municipality;

        if ($sellerMunicipality) {
            $matching = User::where('is_rider', true)
                ->where('rider_status', 'available')
                ->where('municipality', $sellerMunicipality)
                ->get();

            if ($matching->count() === 1) {
                return $matching->first();
            }
            if ($matching->count() > 1) {
                return null; // real choice to make — don't guess
            }
        }

        $available = User::where('is_rider', true)->where('rider_status', 'available')->get();

        return $available->count() === 1 ? $available->first() : null;
    }

    public function openOtpConfirm(int $orderId): void
    {
        $this->confirmingOrderId = $orderId;
        $this->otpInput          = '';
        $this->resetErrorBag();
    }

    public function closeOtpConfirm(): void
    {
        $this->confirmingOrderId = null;
        $this->otpInput          = '';
    }

    public function confirmDelivery(): void
    {
        $this->validate(['otpInput' => 'required|string|size:6']);

        $order = Order::findOrFail($this->confirmingOrderId);

        if (
            $order->delivery_otp !== $this->otpInput ||
            ($order->delivery_otp_expires_at && $order->delivery_otp_expires_at->isPast())
        ) {
            $this->addError('otpInput', 'Incorrect or expired OTP. Ask the buyer to check their SMS.');
            return;
        }

        $order->update([
            'status'                  => 'completed',
            'completed_at'            => now(),
            'delivery_otp'            => null,
            'delivery_otp_expires_at' => null,
        ]);

        AuditService::log('order.completed', "Order {$order->order_number} completed via OTP.", $order);

        $this->closeOtpConfirm();
        $this->dispatch('toast', message: "Order {$order->order_number} completed!", type: 'success');
    }

    private function propagateOrderStatus(int $orderId): void
    {
        $order = Order::find($orderId);
        if (! $order || $order->status === 'completed' || $order->status === 'cancelled') {
            return;
        }

        $statuses = OrderItem::where('order_id', $orderId)->pluck('seller_status');

        if ($statuses->every(fn ($s) => $s === 'ready')) {
            $order->update(['status' => 'ready']);
        } elseif ($statuses->every(fn ($s) => in_array($s, ['confirmed', 'ready']))) {
            $order->update(['status' => 'confirmed']);
        }
    }

    public function render()
    {
        // whereHas('order') excludes items whose parent order no longer exists
        // (e.g. soft-deleted) — the view accesses $item->order->... directly
        // and would crash on a null relation otherwise.
        $items = OrderItem::with(['order.buyer', 'product'])
            ->where('seller_id', Auth::user()->seller->id)
            ->whereHas('order')
            ->when($this->filter !== 'all', fn ($q) => $q->where('seller_status', $this->filter))
            ->latest()
            ->paginate(20);

        // For the "assign a rider" dropdown on ready delivery orders.
        // Auto-suggest: riders whose municipality matches the seller's own
        // and who are marked available surface first — but every rider
        // stays in the list, since a seller can always override manually.
        $sellerMunicipality = Auth::user()->seller->municipality;
        $riders = User::where('is_rider', true)
            ->orderByRaw('CASE WHEN municipality = ? AND rider_status = ? THEN 0 ELSE 1 END', [$sellerMunicipality, 'available'])
            ->orderBy('name')
            ->get();

        return view('livewire.seller-orders', compact('items', 'riders'));
    }
}
