<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use App\Services\AuditService;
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

    // Per-town view (Carrascal → Lanuza): 'all' or one of
    // Seller::MUNICIPALITIES, matched against the pickup (seller's) town.
    public string $townFilter = 'all';
    // Active tab only: 'all' or one of the in-progress DELIVERY_STAGES.
    public string $stageFilter = 'all';

    public function updatedFilter(): void { $this->resetPage(); $this->stageFilter = 'all'; }
    public function updatedTownFilter(): void { $this->resetPage(); }
    public function updatedStageFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->reset('search', 'dateFrom', 'dateTo', 'townFilter', 'stageFilter');
    }

    // Deliver-with-proof modal state (the final out_for_delivery -> delivered step).
    public ?int $deliveringOrderId = null;
    public $proofPhoto = null;
    public bool $codCollectedInput = false;
    // The 6-digit handover code the buyer received by email (orders.delivery_otp).
    public string $handoverCode = '';

    /** How long a delivery handover code stays valid. */
    public const HANDOVER_CODE_HOURS = 24;

    // Mark-failed modal state.
    public ?int $failingOrderId = null;
    public string $failReason = '';

    public function advance(int $orderId): void
    {
        $order = $this->findAssignedOrder($orderId);
        if (! $order) return;

        $next = $order->nextDeliveryStage();
        if (! $next) {
            $this->dispatch('toast', message: __('delivery.toast_no_next_stage'), type: 'error');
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
            // Handover code: emailed to the buyer with the "out for delivery"
            // notice; the rider must type it to mark the order delivered.
            $updates += self::newHandoverCode();
        }

        $order->update($updates);
        $this->notifyStage($order, $next);
        $this->dispatch('toast', message: __('delivery.toast_advanced', ['order' => $order->order_number, 'stage' => __('delivery.stage_' . $next)]), type: 'success');
    }

    public function openDeliverModal(int $orderId): void
    {
        $this->deliveringOrderId = $orderId;
        $this->proofPhoto = null;
        $this->codCollectedInput = false;
        $this->handoverCode = '';
        $this->resetErrorBag();
    }

    public function closeDeliverModal(): void
    {
        $this->deliveringOrderId = null;
        $this->proofPhoto = null;
        $this->codCollectedInput = false;
        $this->handoverCode = '';
    }

    /** A fresh 6-digit handover code and its expiry, as order attributes. */
    private static function newHandoverCode(): array
    {
        return [
            'delivery_otp' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'delivery_otp_expires_at' => now()->addHours(self::HANDOVER_CODE_HOURS),
        ];
    }

    /**
     * "Send the code again" in the Delivered dialog — when the buyer can't
     * find the email. Keeps a still-valid code (so an email already received
     * stays right), makes a new one if it expired or the order never had one,
     * and emails the buyer again. At most once a minute per order.
     */
    public function resendHandoverCode(): void
    {
        $order = $this->findAssignedOrder($this->deliveringOrderId);
        if (! $order || $order->delivery_status !== 'out_for_delivery') {
            return;
        }

        if (! \Illuminate\Support\Facades\Cache::add("handover-code-resend:{$order->id}", 1, 60)) {
            $this->dispatch('toast', message: __('delivery.handover_code_wait'), type: 'warning');

            return;
        }

        if (! $order->delivery_otp || ($order->delivery_otp_expires_at && $order->delivery_otp_expires_at->isPast())) {
            $order->update(self::newHandoverCode());
        }

        app(\App\Services\OrderNotifier::class)->deliveryCode($order);
        AuditService::log('order.handover_code_resent', "Delivery code for order {$order->order_number} emailed to the buyer again (rider request).", $order);
        $this->resetErrorBag('handoverCode');
        $this->dispatch('toast', message: __('delivery.handover_code_resent'), type: 'success');
    }

    public function deliverWithProof(): void
    {
        $order = $this->findAssignedOrder($this->deliveringOrderId);
        if (! $order) return;

        $this->validate([
            'proofPhoto' => 'nullable|image|max:4096',
            'codCollectedInput' => 'boolean',
        ]);

        // The buyer's emailed handover code proves the order reached them.
        // (Orders that went out before codes existed have none — not required.)
        if ($order->delivery_otp) {
            $entered = preg_replace('/\D/', '', $this->handoverCode);
            if ($order->delivery_otp_expires_at && $order->delivery_otp_expires_at->isPast()) {
                $this->addError('handoverCode', __('delivery.handover_code_expired'));
                return;
            }
            if (! hash_equals($order->delivery_otp, $entered)) {
                $this->addError('handoverCode', __('delivery.handover_code_wrong'));
                return;
            }
        }

        if ($order->payment_method === 'cod' && ! $this->codCollectedInput) {
            $this->addError('codCollectedInput', __('delivery.cod_confirm_first'));
            return;
        }

        $codeVerified = (bool) $order->delivery_otp;

        $proofPath = $this->proofPhoto ? $this->proofPhoto->store('delivery-proof', config('filesystems.public_disk')) : null;

        $order->update([
            'delivery_status' => 'delivered',
            'status' => 'completed',
            'completed_at' => now(),
            'delivered_at' => now(),
            'delivery_proof_path' => $proofPath,
            'cod_collected' => $this->codCollectedInput,
            'delivery_otp' => null,
            'delivery_otp_expires_at' => null,
            // Cash on delivery is paid the moment the rider collects it.
            ...($order->payment_method === 'cod' && $this->codCollectedInput ? ['payment_status' => 'paid'] : []),
        ]);

        AuditService::log('order.delivery_status_changed', "Order {$order->order_number} delivery status -> delivered.", $order, [
            'cod_collected' => $this->codCollectedInput,
            'has_proof_photo' => (bool) $proofPath,
            'handover_code_verified' => $codeVerified,
        ]);

        $this->notifyStage($order, 'delivered');
        $this->closeDeliverModal();
        $this->dispatch('toast', message: __('delivery.toast_delivered', ['order' => $order->order_number]), type: 'success');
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

        app(\App\Services\OrderNotifier::class)->deliveryFailed($order, $this->failReason);

        $this->closeFailModal();
        $this->dispatch('toast', message: __('delivery.toast_failed', ['order' => $order->order_number]), type: 'warning');
    }

    /** A rider retries after a failed attempt by re-assigning themselves back to 'assigned'. */
    public function retryDelivery(int $orderId): void
    {
        $order = $this->findAssignedOrder($orderId);
        if (! $order) return;

        $order->update(['delivery_status' => 'assigned', 'delivery_failed_reason' => null]);
        AuditService::log('order.delivery_retry', "Order {$order->order_number} delivery re-attempted.", $order);
        $this->dispatch('toast', message: __('delivery.toast_reset', ['order' => $order->order_number]), type: 'success');
    }

    /**
     * Rider guidelines (`delivery.guideline_<key>` strings), shown on the
     * dashboard and accepted once before the rider can go online.
     */
    public const GUIDELINES = [
        'helmet' => '🪖', 'attire' => '👕', 'id' => '🪪', 'courtesy' => '🙂',
        'food' => '🍱', 'traffic' => '🚦', 'no_smoking' => '🚭', 'exact_cash' => '💵',
    ];

    public function acceptGuidelines(): void
    {
        $rider = Auth::user();
        if ($rider->hasAcceptedRiderGuidelines()) return;

        // Not in $fillable — only the rider themselves, from here.
        $rider->forceFill(['rider_guidelines_accepted_at' => now()])->save();
        AuditService::log('rider.guidelines_accepted', "Rider {$rider->name} accepted the rider guidelines.", $rider);
        $this->dispatch('toast', message: __('delivery.guidelines_accepted_toast'), type: 'success');
    }

    /**
     * The rider's phone shares its position while they're online (rider
     * dashboard, every 2 minutes) so new delivery orders go to the rider
     * nearest the seller. Outside the service area it's ignored.
     */
    public function updateLocation(mixed $lat, mixed $lng): void
    {
        $rider = Auth::user();
        if (! is_numeric($lat) || ! is_numeric($lng)) return;
        $lat = (float) $lat;
        $lng = (float) $lng;
        if ($lat < 8.5 || $lat > 10.5 || $lng < 125.5 || $lng > 126.6) return;

        $rider->forceFill(['latitude' => $lat, 'longitude' => $lng, 'location_updated_at' => now()])->save();

        if ($rider->rider_status === 'available') {
            app(\App\Services\RiderAssignmentService::class)->assignWaitingOrders();
        }
    }

    public function setAvailability(string $status): void
    {
        if (! in_array($status, User::RIDER_STATUSES, true)) return;

        // Going online (available or busy) needs the guidelines accepted;
        // going offline never does.
        if ($status !== 'offline' && ! Auth::user()->hasAcceptedRiderGuidelines()) {
            $this->dispatch('toast', message: __('delivery.guidelines_accept_first'), type: 'error');
            return;
        }

        Auth::user()->update(['rider_status' => $status]);
        $this->dispatch('toast', message: __('delivery.toast_availability', ['status' => __('delivery.status_' . $status)]), type: 'success');

        // Coming online picks up any delivery that was waiting for a rider,
        // and starts sharing the phone's position (rider-dashboard view).
        if ($status === 'available') {
            $this->dispatch('rider-online');
            app(\App\Services\RiderAssignmentService::class)->assignWaitingOrders();
        }
    }

    private function findAssignedOrder(?int $orderId): ?Order
    {
        $order = $orderId ? Order::where('id', $orderId)->where('rider_id', Auth::id())->first() : null;

        if (! $order) {
            $this->dispatch('toast', message: __('delivery.toast_not_yours'), type: 'error');
        }

        return $order;
    }

    private function notifyStage(Order $order, string $stage): void
    {
        AuditService::log('order.delivery_status_changed', "Order {$order->order_number} delivery status -> {$stage}.", $order);

        app(\App\Services\OrderNotifier::class)->deliveryStage($order, $stage);
    }

    /**
     * Pickup town (the seller's municipality — one seller per order, see
     * BuyerCart::checkout()) and drop-off town (the buyer's saved
     * municipality, else whichever service-area town the free-text delivery
     * address mentions). Either can be null when nothing's been recorded.
     *
     * @return array{pickup: ?string, dropoff: ?string}
     */
    private function routeTowns(Order $order): array
    {
        $pickup = $order->items->first()?->product?->seller?->municipality;

        $dropoff = $order->buyer?->municipality;
        if (! $dropoff && $order->delivery_address) {
            $dropoff = collect(Seller::MUNICIPALITIES)
                ->first(fn ($town) => str_contains(mb_strtolower($order->delivery_address), mb_strtolower($town)));
        }

        return ['pickup' => $pickup, 'dropoff' => $dropoff];
    }

    public function render()
    {
        $rider = Auth::user();
        $inProgress = array_values(array_diff(Order::DELIVERY_STAGES, ['delivered']));

        $orders = Order::with(['buyer', 'items.product.seller'])
            ->where('rider_id', $rider->id)
            ->when(
                $this->filter === 'active',
                fn ($q) => $q->whereNotIn('delivery_status', ['delivered', 'failed']),
                fn ($q) => $q->whereIn('delivery_status', ['delivered', 'failed']),
            )
            ->when(
                $this->filter === 'active' && in_array($this->stageFilter, $inProgress, true),
                fn ($q) => $q->where('delivery_status', $this->stageFilter),
            )
            ->when(
                in_array($this->townFilter, Seller::MUNICIPALITIES, true),
                fn ($q) => $q->whereHas('items.product.seller', fn ($s) => $s->where('municipality', $this->townFilter)),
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

        // Attach route towns and, for active work, float pickups in the
        // rider's own town to the top of the page (same preference
        // RiderAssignmentService uses when auto-assigning).
        $orders->setCollection(
            $orders->getCollection()
                ->each(fn (Order $o) => $o->setAttribute('route_towns', $this->routeTowns($o)))
                ->when(
                    $this->filter === 'active' && $rider->municipality,
                    fn ($c) => $c->sortBy(fn (Order $o) => $o->route_towns['pickup'] === $rider->municipality ? 0 : 1)->values(),
                )
        );

        // Coverage: active deliveries per pickup town, Carrascal → Lanuza.
        $activeByTown = array_fill_keys(Seller::MUNICIPALITIES, 0);
        $unknownTownCount = 0;
        Order::with('items.product.seller')
            ->where('rider_id', $rider->id)
            ->whereNotIn('delivery_status', ['delivered', 'failed'])
            ->get()
            ->each(function (Order $o) use (&$activeByTown, &$unknownTownCount) {
                $town = $this->routeTowns($o)['pickup'];
                isset($activeByTown[$town]) ? $activeByTown[$town]++ : $unknownTownCount++;
            });

        // Today's summary.
        $today = [
            'assigned'  => Order::where('rider_id', $rider->id)->whereDate('assigned_at', today())->count(),
            'delivered' => Order::where('rider_id', $rider->id)->where('delivery_status', 'delivered')->whereDate('delivered_at', today())->count(),
            'failed'    => Order::where('rider_id', $rider->id)->where('delivery_status', 'failed')->whereDate('updated_at', today())->count(),
        ];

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
            'orders', 'deliveredCount', 'failedCount', 'successRate', 'avgDeliveryTime', 'estimatedEarnings',
            'rider', 'activeByTown', 'unknownTownCount', 'today', 'inProgress'
        ) + ['municipalities' => Seller::MUNICIPALITIES]);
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
