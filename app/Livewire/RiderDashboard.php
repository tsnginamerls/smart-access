<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SmsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Rider-facing delivery simulation (panel feedback items 10-11). A rider
 * advances an assigned order one stage at a time — assigned -> picked_up ->
 * out_for_delivery -> delivered — mirroring the verify/reject button style
 * already used in AdminSellers/AdminBuyers, not a live GPS integration.
 */
class RiderDashboard extends Component
{
    use WithPagination, WithFileUploads;

    public string $filter = 'active'; // active | delivered
    public string $search = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    public function updatedFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->reset('search', 'dateFrom', 'dateTo');
    }

    // Deliver-with-proof modal state (the final out_for_delivery -> delivered step).
    public ?int $deliveringOrderId = null;
    public $proofPhoto = null;
    public bool $codCollectedInput = false;

    // Mark-failed modal state.
    public ?int $failingOrderId = null;
    public string $failReason = '';

    public function advance(int $orderId): void
    {
        $order = $this->findAssignedOrder($orderId);
        if (! $order) return;

        $next = $order->nextDeliveryStage();
        if (! $next) {
            $this->dispatch('toast', message: 'This order has no further delivery stage.', type: 'error');
            return;
        }

        // The final stage needs proof/COD confirmation — handled by
        // deliverWithProof() instead, opened via the modal below.
        if ($next === 'delivered') {
            $this->openDeliverModal($orderId);
            return;
        }

        $updates = ['delivery_status' => $next];
        if ($next === 'picked_up') {
            $updates['picked_up_at'] = now();
        } elseif ($next === 'out_for_delivery') {
            $updates['out_for_delivery_at'] = now();
        }

        $order->update($updates);
        $this->notifyStage($order, $next);
        $this->dispatch('toast', message: "Order #{$order->order_number} advanced to " . str_replace('_', ' ', $next) . '.', type: 'success');
    }

    public function openDeliverModal(int $orderId): void
    {
        $this->deliveringOrderId = $orderId;
        $this->proofPhoto = null;
        $this->codCollectedInput = false;
        $this->resetErrorBag();
    }

    public function closeDeliverModal(): void
    {
        $this->deliveringOrderId = null;
        $this->proofPhoto = null;
        $this->codCollectedInput = false;
    }

    public function deliverWithProof(): void
    {
        $order = $this->findAssignedOrder($this->deliveringOrderId);
        if (! $order) return;

        $this->validate([
            'proofPhoto' => 'nullable|image|max:4096',
            'codCollectedInput' => 'boolean',
        ]);

        if ($order->payment_method === 'cod' && ! $this->codCollectedInput) {
            $this->addError('codCollectedInput', 'Confirm the COD amount was collected before marking this delivered.');
            return;
        }

        $proofPath = $this->proofPhoto ? $this->proofPhoto->store('delivery-proof', config('filesystems.public_disk')) : null;

        $order->update([
            'delivery_status' => 'delivered',
            'status' => 'completed',
            'completed_at' => now(),
            'delivered_at' => now(),
            'delivery_proof_path' => $proofPath,
            'cod_collected' => $this->codCollectedInput,
        ]);

        AuditService::log('order.delivery_status_changed', "Order {$order->order_number} delivery status -> delivered.", $order, [
            'cod_collected' => $this->codCollectedInput,
            'has_proof_photo' => (bool) $proofPath,
        ]);

        $this->notifyStage($order, 'delivered');
        $this->closeDeliverModal();
        $this->dispatch('toast', message: "Order #{$order->order_number} marked delivered.", type: 'success');
    }

    public function openFailModal(int $orderId): void
    {
        $this->failingOrderId = $orderId;
        $this->failReason = '';
        $this->resetErrorBag();
    }

    public function closeFailModal(): void
    {
        $this->failingOrderId = null;
        $this->failReason = '';
    }

    public function markFailed(): void
    {
        $order = $this->findAssignedOrder($this->failingOrderId);
        if (! $order) return;

        $this->validate(['failReason' => 'required|string|min:5|max:255']);

        $order->update([
            'delivery_status' => 'failed',
            'delivery_failed_reason' => $this->failReason,
        ]);

        AuditService::log('order.delivery_failed', "Order {$order->order_number} delivery failed: {$this->failReason}", $order);

        $buyer = $order->buyer;
        if ($buyer?->phone) {
            app(SmsService::class)->send(
                $buyer->phone,
                "Your Smart Market order #{$order->order_number} could not be delivered ({$this->failReason}). The seller will contact you to reschedule."
            );
        }

        $this->closeFailModal();
        $this->dispatch('toast', message: "Order #{$order->order_number} marked as failed.", type: 'warning');
    }

    /** A rider retries after a failed attempt by re-assigning themselves back to 'assigned'. */
    public function retryDelivery(int $orderId): void
    {
        $order = $this->findAssignedOrder($orderId);
        if (! $order) return;

        $order->update(['delivery_status' => 'assigned', 'delivery_failed_reason' => null]);
        AuditService::log('order.delivery_retry', "Order {$order->order_number} delivery re-attempted.", $order);
        $this->dispatch('toast', message: "Order #{$order->order_number} reset for another attempt.", type: 'success');
    }

    public function setAvailability(string $status): void
    {
        if (! in_array($status, User::RIDER_STATUSES, true)) return;

        Auth::user()->update(['rider_status' => $status]);
        $this->dispatch('toast', message: 'Availability set to ' . str_replace('_', ' ', $status) . '.', type: 'success');
    }

    private function findAssignedOrder(?int $orderId): ?Order
    {
        $order = $orderId ? Order::where('id', $orderId)->where('rider_id', Auth::id())->first() : null;

        if (! $order) {
            $this->dispatch('toast', message: 'That order is not assigned to you.', type: 'error');
        }

        return $order;
    }

    private function notifyStage(Order $order, string $stage): void
    {
        AuditService::log('order.delivery_status_changed', "Order {$order->order_number} delivery status -> {$stage}.", $order);

        $buyer = $order->buyer;
        if (! $buyer?->phone) return;

        $messages = [
            'picked_up'        => "Your Smart Market order #{$order->order_number} has been picked up by the rider and is on its way to being delivered.",
            'out_for_delivery' => "Your Smart Market order #{$order->order_number} is out for delivery now!",
            'delivered'        => "Your Smart Market order #{$order->order_number} has been delivered. Thank you for shopping with us!",
        ];
        if (isset($messages[$stage])) {
            app(SmsService::class)->send($buyer->phone, $messages[$stage]);
        }
    }

    public function render()
    {
        $orders = Order::with(['buyer', 'items.product'])
            ->where('rider_id', Auth::id())
            ->when(
                $this->filter === 'active',
                fn ($q) => $q->whereNotIn('delivery_status', ['delivered', 'failed']),
                fn ($q) => $q->whereIn('delivery_status', ['delivered', 'failed']),
            )
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('order_number', 'like', $term)
                          ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', $term));
                });
            })
            ->when($this->dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->latest()
            ->paginate(20);

        // Lifetime stats (not scoped to the current filter/search/page) so
        // the summary strip stays stable while a rider flips between tabs
        // or searches their history.
        $deliveredCount = Order::where('rider_id', Auth::id())->where('delivery_status', 'delivered')->count();
        $failedCount = Order::where('rider_id', Auth::id())->where('delivery_status', 'failed')->count();
        $attempted = $deliveredCount + $failedCount;
        $successRate = $attempted > 0 ? (int) round(($deliveredCount / $attempted) * 100) : null;

        $avgDeliveryMinutes = Order::where('rider_id', Auth::id())
            ->where('delivery_status', 'delivered')
            ->whereNotNull('assigned_at')
            ->whereNotNull('delivered_at')
            ->get(['assigned_at', 'delivered_at'])
            ->avg(fn (Order $o) => $o->assigned_at->diffInMinutes($o->delivered_at));

        $avgDeliveryTime = $avgDeliveryMinutes !== null ? $this->formatMinutes((int) round($avgDeliveryMinutes)) : null;

        $estimatedEarnings = $deliveredCount * (float) config('services.rider_delivery_fee', 50);

        return view('livewire.rider-dashboard', compact(
            'orders', 'deliveredCount', 'failedCount', 'successRate', 'avgDeliveryTime', 'estimatedEarnings'
        ));
    }

    private function formatMinutes(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . ' min';
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        return $remaining > 0 ? "{$hours}h {$remaining}m" : "{$hours}h";
    }
}
