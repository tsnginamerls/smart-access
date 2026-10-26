<?php

namespace App\Services;

use App\Models\CommissionSettlement;
use App\Models\OrderItem;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Commission management (panel revision) — how the platform and sellers
 * share each sale:
 *
 *   - Rate: the seller's own rate (sellers.commission_rate) if an admin set
 *     one, else the site default (site_settings.commission_rate).
 *   - It's taken on the item price only (order_items.subtotal) — never on the
 *     delivery fee, which belongs to logistics.
 *   - The rate is copied onto each order item when the order is placed
 *     (OrderItem::creating → snapshot()), so changing a rate never rewrites
 *     past orders. Items from before the module have no rate (NULL = no
 *     commission) unless an admin applies the current rates to them.
 *   - Commission is earned only on COMPLETED orders, dated by completion —
 *     the same rule SellerAnalytics uses for revenue, so the two agree.
 *   - Balance = commission earned (all time) − settlements recorded.
 */
class Commission
{
    public const MAX_RATE = 50;

    public static function defaultRate(): float
    {
        return (float) (SiteSetting::current()->commission_rate ?? 0);
    }

    public static function rateFor(Seller|int|null $seller): float
    {
        $seller = is_int($seller) ? Seller::find($seller) : $seller;

        return $seller?->commission_rate !== null ? (float) $seller->commission_rate : self::defaultRate();
    }

    /** Copies the applicable rate and amount onto a new order item. */
    public static function snapshot(OrderItem $item): void
    {
        if ($item->commission_rate !== null || ! $item->seller_id) {
            return;
        }

        $rate = self::rateFor((int) $item->seller_id);
        $item->commission_rate = $rate;
        $item->commission_amount = round((float) $item->subtotal * $rate / 100, 2);
    }

    /**
     * Gives items placed before commissions existed the seller's current
     * rate. An explicit admin action (audit-logged), never automatic.
     */
    public static function applyToPastItems(User $admin): int
    {
        $count = 0;

        OrderItem::whereNull('commission_rate')->whereNotNull('seller_id')->with('seller')
            ->chunkById(200, function ($items) use (&$count) {
                foreach ($items as $item) {
                    $rate = self::rateFor($item->seller);
                    $item->forceFill([
                        'commission_rate' => $rate,
                        'commission_amount' => round((float) $item->subtotal * $rate / 100, 2),
                    ])->saveQuietly();
                    $count++;
                }
            });

        AuditService::log('commission.applied_to_past', "Admin {$admin->name} applied current commission rates to {$count} older order item(s)");

        return $count;
    }

    public static function itemsWithoutRate(): int
    {
        return OrderItem::whereNull('commission_rate')->whereNotNull('seller_id')->count();
    }

    /**
     * Per-seller ledger. $from/$to limit the "earned" figures (by completion
     * date); balances are always all-time.
     *
     * @return Collection<int, array{seller: Seller, orders: int, gross: float, commission: float, net: float,
     *         settled: float, earned_all: float, settled_all: float, balance: float, rate: float}>
     */
    public static function ledger(?Carbon $from = null, ?Carbon $to = null, ?Seller $only = null): Collection
    {
        $items = OrderItem::query()
            ->whereNotNull('seller_id')
            ->when($only, fn ($q) => $q->where('seller_id', $only->id))
            ->whereHas('order', fn ($o) => $o->where('status', 'completed'))
            ->with('order:id,status,completed_at,updated_at')
            ->get(['id', 'order_id', 'seller_id', 'subtotal', 'commission_amount'])
            ->each(fn ($i) => $i->completedOn = $i->order->completed_at ?? $i->order->updated_at);

        $settlements = CommissionSettlement::query()
            ->when($only, fn ($q) => $q->where('seller_id', $only->id))
            ->get(['seller_id', 'amount', 'settled_on']);

        $inPeriod = fn ($date) => (! $from || $date >= $from) && (! $to || $date <= $to);

        $sellerIds = $items->pluck('seller_id')->merge($settlements->pluck('seller_id'))->unique();
        $sellers = Seller::with('user')->whereIn('id', $sellerIds)->get()->keyBy('id');

        return $sellerIds->map(function ($sellerId) use ($items, $settlements, $sellers, $inPeriod) {
            $seller = $sellers[$sellerId] ?? null;
            if (! $seller) {
                return null;
            }

            $mine = $items->where('seller_id', $sellerId);
            $period = $mine->filter(fn ($i) => $inPeriod($i->completedOn));
            $paid = $settlements->where('seller_id', $sellerId);

            $gross = round((float) $period->sum('subtotal'), 2);
            $commission = round((float) $period->sum('commission_amount'), 2);
            $earnedAll = round((float) $mine->sum('commission_amount'), 2);
            $settledAll = round((float) $paid->sum('amount'), 2);

            return [
                'seller' => $seller,
                'orders' => $period->pluck('order_id')->unique()->count(),
                'gross' => $gross,
                'commission' => $commission,
                'net' => round($gross - $commission, 2),
                'settled' => round((float) $paid->filter(fn ($s) => $inPeriod($s->settled_on))->sum('amount'), 2),
                'earned_all' => $earnedAll,
                'settled_all' => $settledAll,
                'balance' => round($earnedAll - $settledAll, 2),
                'rate' => self::rateFor($seller),
            ];
        })->filter()->sortByDesc('balance')->values();
    }

    public static function recordSettlement(Seller $seller, float $amount, string $method, Carbon $on, ?string $reference, ?string $notes, User $admin): CommissionSettlement
    {
        return DB::transaction(function () use ($seller, $amount, $method, $on, $reference, $notes, $admin) {
            $settlement = CommissionSettlement::create([
                'seller_id' => $seller->id,
                'amount' => round($amount, 2),
                'method' => $method,
                'reference' => $reference,
                'notes' => $notes,
                'settled_on' => $on->toDateString(),
                'recorded_by' => $admin->id,
            ]);

            AuditService::log(
                'commission.settled',
                "Admin {$admin->name} recorded a ₱" . number_format($amount, 2) . " commission settlement from {$seller->business_name} (#{$seller->id}) via {$settlement->methodLabel()}",
                $seller,
                ['seller_id' => $seller->id, 'amount' => $amount, 'method' => $method]
            );

            return $settlement;
        });
    }
}
