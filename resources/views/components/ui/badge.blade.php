{{--
    The one status pill (rounded-full). The status → color mapping lives
    ONLY here, so "pending" looks the same on the buyer, seller, rider and
    admin pages.

    `status` + optional `kind` picks the color and, when no slot is given,
    the translated label:
      kind="order"     pending/confirmed/ready/completed/cancelled (buyer.status_*)
      kind="delivery"  assigned/picked_up/out_for_delivery/delivered/failed (delivery.stage_*)
      kind="rider"     available/busy/offline (delivery.status_*)
      kind="dispute"   open/resolved/dismissed (disputes.status_*)
      kind="payment"   paid/pending/unpaid/refunded (buyer.payment_status_*)
    Any other status (e.g. admin's verified/rejected) still gets its color;
    pass the label as the slot. Or skip `status` and pass `tone` directly:
    brand | success | warning | danger | info | neutral.

    <x-ui.badge :status="$order->status" />
    <x-ui.badge kind="delivery" :status="$order->delivery_status" />
    <x-ui.badge tone="info">New</x-ui.badge>
--}}
@props([
    'status' => null,
    'kind' => 'order',
    'tone' => null,
    'size' => 'sm',
    'dot' => false,
])

@php
    $statusTones = [
        // orders / seller line items
        'pending' => 'warning', 'confirmed' => 'info', 'ready' => 'brand',
        'completed' => 'success', 'cancelled' => 'danger',
        // delivery stages
        'assigned' => 'info', 'picked_up' => 'info', 'out_for_delivery' => 'brand',
        'delivered' => 'success', 'failed' => 'danger',
        // rider availability
        'available' => 'success', 'busy' => 'warning', 'offline' => 'neutral',
        // disputes
        'open' => 'warning', 'resolved' => 'success', 'dismissed' => 'neutral',
        // payments
        'paid' => 'success', 'unpaid' => 'warning', 'refunded' => 'neutral',
        // accounts / ID verification / reviews
        'verified' => 'success', 'approved' => 'success', 'active' => 'success',
        'rejected' => 'danger', 'suspended' => 'danger', 'inactive' => 'neutral',
    ];
    $labelKeys = [
        'order' => 'buyer.status_',
        'delivery' => 'delivery.stage_',
        'rider' => 'delivery.status_',
        'dispute' => 'disputes.status_',
        'payment' => 'buyer.payment_status_',
    ];
    $tones = [
        'brand' => 'bg-brand-100 text-brand-800',
        'success' => 'bg-success-100 text-success-800',
        'warning' => 'bg-warning-100 text-warning-800',
        'danger' => 'bg-danger-100 text-danger-700',
        'info' => 'bg-info-100 text-info-800',
        'neutral' => 'bg-stone-100 text-stone-600',
    ];
    $dots = [
        'brand' => 'bg-brand-500', 'success' => 'bg-success-500', 'warning' => 'bg-warning-500',
        'danger' => 'bg-danger-500', 'info' => 'bg-info-500', 'neutral' => 'bg-stone-400',
    ];

    $resolvedTone = $tone ?? ($statusTones[$status] ?? 'neutral');

    $label = null;
    if (trim($slot) === '' && $status !== null) {
        $key = ($labelKeys[$kind] ?? 'buyer.status_') . $status;
        $label = \Illuminate\Support\Facades\Lang::has($key) ? __($key) : \Illuminate\Support\Str::headline($status);
    }

    $sizeClasses = $size === 'xs' ? 'text-[11px] px-2 py-0.5' : 'text-xs px-2.5 py-1';
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full font-semibold whitespace-nowrap leading-none', $sizeClasses, $tones[$resolvedTone] ?? $tones['neutral']]) }}>
    @if($dot)<span class="w-1.5 h-1.5 rounded-full {{ $dots[$resolvedTone] ?? $dots['neutral'] }}" aria-hidden="true"></span>@endif
    {{ $label ?? $slot }}
</span>
