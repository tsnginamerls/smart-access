<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Carbon;

/**
 * The "estimated arrival" a buyer sees at the top of an order once the
 * seller has confirmed it (TikTok-Shop style "Estimated delivery: Oct 9 –
 * Oct 11"). A plain, explainable rule — no routing or courier data:
 *
 * - Delivery: seller_confirmed_at + N days, N from
 *   services.eta_local_delivery_days when the seller's town is the
 *   drop-off town, else services.eta_cross_town_delivery_days (an unknown
 *   town on either side counts as cross-town, like the delivery fee).
 * - Pickup:   seller_confirmed_at + services.eta_pickup_days, unless the
 *   buyer scheduled a pickup date at checkout — then exactly that date.
 *
 * Returns null until the seller confirms, and for cancelled orders. The
 * window is fixed once confirmed (computed from a stored timestamp), so it
 * never shifts while the buyer waits.
 */
class OrderEta
{
    /**
     * @return array{kind: 'delivery'|'pickup', from: Carbon, to: Carbon, local: ?bool}|null
     */
    public static function for(Order $order): ?array
    {
        if ($order->status === 'cancelled' || ! $order->seller_confirmed_at) {
            return null;
        }

        $start = $order->seller_confirmed_at->copy()->timezone(config('app.timezone'))->startOfDay();

        if (! $order->isDelivery()) {
            if ($order->scheduled_pickup_at) {
                $day = $order->scheduled_pickup_at->copy()->timezone(config('app.timezone'))->startOfDay();

                return ['kind' => 'pickup', 'from' => $day, 'to' => $day->copy(), 'local' => null];
            }

            [$min, $max] = self::days('services.eta_pickup_days', [1, 2]);

            return ['kind' => 'pickup', 'from' => $start->copy()->addDays($min), 'to' => $start->copy()->addDays($max), 'local' => null];
        }

        $sellerTown = $order->items->first()?->seller?->municipality;
        $local = $sellerTown !== null && $sellerTown === $order->dropoffMunicipality();

        [$min, $max] = $local
            ? self::days('services.eta_local_delivery_days', [1, 2])
            : self::days('services.eta_cross_town_delivery_days', [2, 3]);

        return ['kind' => 'delivery', 'from' => $start->copy()->addDays($min), 'to' => $start->copy()->addDays($max), 'local' => $local];
    }

    /**
     * "1-2" → [1, 2]; "2" → [2, 2]. A malformed value falls back to the
     * default instead of breaking the order page.
     *
     * @param  array{0: int, 1: int}  $default
     * @return array{0: int, 1: int}
     */
    private static function days(string $key, array $default): array
    {
        if (! preg_match('/^\s*(\d+)\s*(?:-\s*(\d+))?\s*$/', (string) config($key), $m)) {
            return $default;
        }

        $min = (int) $m[1];
        $max = isset($m[2]) ? (int) $m[2] : $min;

        return $min <= $max ? [$min, $max] : [$max, $min];
    }

    /** "Oct 9 – Oct 11", or "Oct 9" for a single day; the year only when it isn't this year. */
    public static function formatRange(Carbon $from, Carbon $to): string
    {
        $format = fn (Carbon $d) => $d->translatedFormat($d->isCurrentYear() ? 'M j' : 'M j, Y');

        return $from->isSameDay($to) ? $format($from) : $format($from) . ' – ' . $format($to);
    }
}
