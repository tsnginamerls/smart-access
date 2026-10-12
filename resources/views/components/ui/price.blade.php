{{--
    The one way to show a peso amount: "₱1,234.50" — peso sign, thousands
    separator, always 2 decimals, never wraps between sign and digits.

    <x-ui.price :amount="$order->total" />
    <x-ui.price :amount="$item->subtotal" class="text-lg font-bold text-brand-600" />
--}}
@props(['amount' => 0])
<span {{ $attributes->class('whitespace-nowrap tabular-nums') }}>₱{{ number_format((float) $amount, 2) }}</span>
