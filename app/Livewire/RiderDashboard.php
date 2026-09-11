<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\AuditService;
use App\Services\SmsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Rider-facing delivery simulation (panel feedback items 10-11). A rider
 * advances an assigned order one stage at a time — assigned -> picked_up ->
 * out_for_delivery -> delivered — mirroring the verify/reject button style
 * already used in AdminSellers/AdminBuyers, not a live GPS integration.
 */
class RiderDashboard extends Component
{
    use WithPagination;

    public string $filter = 'active'; // active | delivered

    public function advance(int $orderId): void
    {
        $order = Order::where('id', $orderId)
            ->where('rider_id', Auth::id())
            ->first();

        if (! $order) {
            $this->dispatch('toast', message: 'That order is not assigned to you.', type: 'error');
            return;
        }

        $next = $order->nextDeliveryStage();
        if (! $next) {
            $this->dispatch('toast', message: 'This order has no further delivery stage.', type: 'error');
            return;
        }

        $order->update(['delivery_status' => $next]);

        if ($next === 'delivered') {
            $order->update(['status' => 'completed', 'completed_at' => now()]);
        }

        AuditService::log('order.delivery_status_changed', "Order {$order->order_number} delivery status -> {$next}.", $order);

        $buyer = $order->buyer;
        if ($buyer?->phone) {
            $messages = [
                'picked_up'        => "Your Smart Market order #{$order->order_number} has been picked up by the rider and is on its way to being delivered.",
                'out_for_delivery' => "Your Smart Market order #{$order->order_number} is out for delivery now!",
                'delivered'        => "Your Smart Market order #{$order->order_number} has been delivered. Thank you for shopping with us!",
            ];
            if (isset($messages[$next])) {
                app(SmsService::class)->send($buyer->phone, $messages[$next]);
            }
        }

        $this->dispatch('toast', message: "Order #{$order->order_number} advanced to " . str_replace('_', ' ', $next) . '.', type: 'success');
    }

    public function render()
    {
        $orders = Order::with(['buyer', 'items.product'])
            ->where('rider_id', Auth::id())
            ->when(
                $this->filter === 'active',
                fn ($q) => $q->where('delivery_status', '!=', 'delivered'),
                fn ($q) => $q->where('delivery_status', 'delivered'),
            )
            ->latest()
            ->paginate(20);

        return view('livewire.rider-dashboard', compact('orders'));
    }
}
