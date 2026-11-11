<?php

namespace App\Services;

use App\Models\CommissionRate;
use App\Models\CommissionSettlement;
use App\Models\OrderItem;
use App\Models\Product;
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
 *   - Rate: every rate is a dated row in commission_rates (default, category
 *     or seller, each with an effective date — the change history). On a
 *     given day the seller's own rate wins, then the product's category
 *     rate, then the default. A seller with no rows yet falls back to
 *     sellers.commission_rate, and no default row to
 *     site_settings.commission_rate — both are kept in step with the rate in
 *     effect, so older code and installs keep working.
 *   - It's taken on the item price only (order_items.subtotal) — never on the
 *     delivery fee, which belongs to logistics.
 *   - The rate is copied onto each order item when the order is placed
 *     (OrderItem::creating → snapshot()), so changing a rate never rewrites
 *     past orders. Items from before the module have no rate (NULL = no
 *     commission) unless an admin applies the rates to them.
 *   - Commission is earned only on COMPLETED orders, dated by completion —
 *     the same rule SellerAnalytics uses for revenue, so the two agree.
 *   - Balance = commission earned (all time) − settlements recorded.
 */
class Commission
{
    public const MAX_RATE = 50;

    /** The default rate in effect on $on (today when null). */
    public static function defaultRate(?Carbon $on = null): float
    {
        $row = self::latestRow('default', null, $on);

        return $row ? (float) $row->rate : (float) (SiteSetting::current()->commission_rate ?? 0);
    }

    /**
     * The rate for a seller's sale on $on: the seller's rate, else the
     * category's ($categoryId = the product's category), else the default.
     */
    public static function rateFor(Seller|int|null $seller, ?int $categoryId = null, ?Carbon $on = null): float
    {
        return self::resolve($seller, $categoryId, $on)['rate'];
    }

    /** @return array{rate: float, source: string} source = seller | category | default */
    public static function resolve(Seller|int|null $seller, ?int $categoryId = null, ?Carbon $on = null): array
    {
        $seller = is_int($seller) ? Seller::find($seller) : $seller;

        if ($seller) {
            $hasRows = CommissionRate::where('scope', 'seller')->where('seller_id', $seller->id)->exists();
            if ($hasRows) {
                $row = self::latestRow('seller', $seller->id, $on);
                if ($row && $row->rate !== null) {
                    return ['rate' => (float) $row->rate, 'source' => 'seller'];
                }
            } elseif ($seller->commission_rate !== null) {
                return ['rate' => (float) $seller->commission_rate, 'source' => 'seller'];
            }
        }

        if ($categoryId) {
            $row = self::latestRow('category', $categoryId, $on);
            if ($row && $row->rate !== null) {
                return ['rate' => (float) $row->rate, 'source' => 'category'];
            }
        }

        return ['rate' => self::defaultRate($on), 'source' => 'default'];
    }

    /** The newest row of a scope (and target) that has taken effect by $on. */
    private static function latestRow(string $scope, ?int $targetId, ?Carbon $on): ?CommissionRate
    {
        $column = ['category' => 'category_id', 'seller' => 'seller_id'][$scope] ?? null;

        return CommissionRate::where('scope', $scope)
            ->when($column, fn ($q) => $q->where($column, $targetId))
            ->whereDate('effective_from', '<=', ($on ?? now())->toDateString())
            ->orderByDesc('effective_from')->orderByDesc('id')
            ->first();
    }

    /**
     * Records a rate change (a new dated row) and keeps the legacy columns in
     * step when it takes effect today. $rate null removes a category/seller
     * override. Audit-logged.
     */
    public static function setRate(string $scope, ?int $targetId, ?float $rate, Carbon $effectiveFrom, ?string $note, User $admin): CommissionRate
    {
        return DB::transaction(function () use ($scope, $targetId, $rate, $effectiveFrom, $note, $admin) {
            $row = CommissionRate::create([
                'scope' => $scope,
                'category_id' => $scope === 'category' ? $targetId : null,
                'seller_id' => $scope === 'seller' ? $targetId : null,
                'rate' => $rate === null ? null : round($rate, 2),
                'effective_from' => $effectiveFrom->toDateString(),
                'note' => $note,
                'created_by' => $admin->id,
            ]);
            $row->load('category', 'seller');

            self::syncLegacyColumns();

            $what = $rate === null ? 'override removed' : "set to {$rate}%";
            AuditService::log(
                'commission.rate_changed',
                "Admin {$admin->name}: commission for {$row->targetLabel()} {$what}, effective {$effectiveFrom->toFormattedDateString()}" . ($note ? " — {$note}" : ''),
                $row->seller,
                ['scope' => $scope, 'target_id' => $targetId, 'rate' => $rate, 'effective_from' => $effectiveFrom->toDateString()]
            );

            return $row;
        });
    }

    /**
     * site_settings.commission_rate and sellers.commission_rate mirror the
     * rate in effect today — run after every change and daily for scheduled
     * ones (commission:sync-rates).
     */
    public static function syncLegacyColumns(): void
    {
        $default = self::latestRow('default', null, null);
        if ($default) {
            SiteSetting::current()->update(['commission_rate' => $default->rate]);
            SiteSetting::flushMemo();
        }

        CommissionRate::where('scope', 'seller')->distinct()->pluck('seller_id')->each(function ($sellerId) {
            $row = self::latestRow('seller', (int) $sellerId, null);
            Seller::whereKey($sellerId)->update(['commission_rate' => $row?->rate]);
        });
    }

    /** Copies the applicable rate and amount onto a new order item. */
    public static function snapshot(OrderItem $item): void
    {
        if ($item->commission_rate !== null || ! $item->seller_id) {
            return;
        }

        $categoryId = $item->product_id ? Product::whereKey($item->product_id)->value('category_id') : null;
        $rate = self::rateFor((int) $item->seller_id, $categoryId ? (int) $categoryId : null);
        $item->commission_rate = $rate;
        $item->commission_amount = round((float) $item->subtotal * $rate / 100, 2);
    }

    /**
     * Gives items placed before commissions existed the rate that applied
     * on the day they were placed. An explicit admin action (audit-logged), never automatic.
     */
    public static function applyToPastItems(User $admin): int
    {
        $count = 0;

        OrderItem::whereNull('commission_rate')->whereNotNull('seller_id')->with(['seller', 'product:id,category_id'])
            ->chunkById(200, function ($items) use (&$count) {
                foreach ($items as $item) {
                    $rate = self::rateFor($item->seller, $item->product?->category_id, $item->created_at);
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
        // Two grouped queries (all time, and the period) instead of loading
        // every completed order item ever sold.
        $sales = fn () => OrderItem::query()
            ->whereNotNull('seller_id')
            ->when($only, fn ($q) => $q->where('seller_id', $only->id))
            ->groupBy('seller_id');

        $earnedAllBySeller = $sales()->completedBetween()
            ->selectRaw('seller_id, SUM(commission_amount) as earned')
            ->pluck('earned', 'seller_id');

        $periodBySeller = $sales()->completedBetween($from, $to)
            ->selectRaw('seller_id, COUNT(DISTINCT order_id) as orders, SUM(subtotal) as gross, SUM(commission_amount) as commission')
            ->get()
            ->keyBy('seller_id');

        $settlements = CommissionSettlement::query()
            ->when($only, fn ($q) => $q->where('seller_id', $only->id))
            ->get(['seller_id', 'amount', 'settled_on']);

        $inPeriod = fn ($date) => (! $from || $date >= $from) && (! $to || $date <= $to);

        $sellerIds = $earnedAllBySeller->keys()->merge($settlements->pluck('seller_id'))->map(fn ($id) => (int) $id)->unique();
        $sellers = Seller::with('user')->whereIn('id', $sellerIds)->get()->keyBy('id');

        return $sellerIds->map(function ($sellerId) use ($earnedAllBySeller, $periodBySeller, $settlements, $sellers, $inPeriod) {
            $seller = $sellers[$sellerId] ?? null;
            if (! $seller) {
                return null;
            }

            $period = $periodBySeller[$sellerId] ?? null;
            $paid = $settlements->where('seller_id', $sellerId);

            $gross = round((float) ($period->gross ?? 0), 2);
            $commission = round((float) ($period->commission ?? 0), 2);
            $earnedAll = round((float) ($earnedAllBySeller[$sellerId] ?? 0), 2);
            $settledAll = round((float) $paid->sum('amount'), 2);

            return [
                'seller' => $seller,
                'orders' => (int) ($period->orders ?? 0),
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
