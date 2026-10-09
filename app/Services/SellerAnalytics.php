<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything the seller's Analytics page shows, computed in one place so the
 * numbers are consistent with each other and easy to test.
 *
 * Rules every figure follows (also shown on the page under "How these
 * numbers are calculated"):
 * - Revenue = the seller's own line items (order_items.subtotal) on
 *   COMPLETED orders only. Ready/confirmed orders aren't money yet, and the
 *   delivery fee belongs to logistics, not the seller (see CLAUDE.md).
 * - A sale counts on the day the order was completed (completed_at), not the
 *   day it was placed. Dates are in the site's timezone (Asia/Manila).
 * - Orders are counted once per checkout (distinct order_id), not per item.
 * - Each figure is compared with the previous period of the same length.
 *
 * Grouping is done in PHP rather than SQL date functions on purpose:
 * SQLite (tests/local) and PostgreSQL (production) disagree on those, which
 * already broke this page once in production.
 */
class SellerAnalytics
{
    public const RANGES = ['7d', '30d', '90d', '12m'];

    /** Per-report memo (product views are used by two sections). */
    private array $cache = [];

    public function __construct(private Seller $seller, private string $range = '30d')
    {
        if (! in_array($this->range, self::RANGES, true)) {
            $this->range = '30d';
        }
    }

    public function report(): array
    {
        [$start, $end, $prevStart] = $this->period();

        $items = OrderItem::query()
            ->where('seller_id', $this->seller->id)
            ->whereHas('order')
            ->with(['order:id,status,buyer_id,fulfillment_method,created_at,updated_at,completed_at', 'product:id,name_en,stock,active'])
            ->get();

        $completed = $items->filter(fn ($i) => $i->order->status === 'completed')
            ->each(fn ($i) => $i->completedOn = $i->order->completed_at ?? $i->order->updated_at);

        $current  = $completed->filter(fn ($i) => $i->completedOn->between($start, $end));
        $previous = $completed->filter(fn ($i) => $i->completedOn->between($prevStart, $start->copy()->subSecond()));

        $kpis = $this->kpis($current, $previous, $items, $completed, $start, $end, $prevStart);

        return [
            'range'      => $this->range,
            'start'      => $start,
            'end'        => $end,
            'kpis'       => $kpis,
            'chart'      => $this->chart($current, $start, $end),
            'pipeline'   => $this->pipeline($items),
            'allTime'    => [
                'revenue' => (float) $completed->sum('subtotal'),
                'orders'  => $completed->pluck('order_id')->unique()->count(),
            ],
            'fulfillment' => $this->fulfillment($current),
            'weekdays'   => $this->weekdays($current),
            'products'   => $this->topProducts($current, $start, $end),
            'notSelling' => $this->viewedNotSelling($current, $start, $end),
            'restock'    => $this->restock($items),
            'ratings'    => $this->ratings(),
            'growth'     => $this->seller->growthBreakdown(),
        ];
    }

    /** [start, end, previousStart] for the selected range. */
    /**
     * Earnings for the seller dashboard cards — same rules as report():
     * completed orders only, the seller's own line items (no delivery fee),
     * dated by completion in the site timezone, orders counted per checkout.
     *
     * @return array<string, array{amount: float, orders: int, from: ?Carbon, to: Carbon}>
     *         keys: today, week (Monday → today), month, all
     */
    public function earningsSummary(): array
    {
        $now = now();
        $periods = [
            'today' => $now->copy()->startOfDay(),
            'week'  => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
            'all'   => null,
        ];

        $completed = OrderItem::query()
            ->where('seller_id', $this->seller->id)
            ->whereHas('order', fn ($o) => $o->where('status', 'completed'))
            ->with('order:id,status,updated_at,completed_at')
            ->get(['id', 'order_id', 'subtotal'])
            ->each(fn ($i) => $i->completedOn = $i->order->completed_at ?? $i->order->updated_at);

        $first = $completed->min('completedOn');

        $out = [];
        foreach ($periods as $key => $from) {
            $items = $from ? $completed->filter(fn ($i) => $i->completedOn->between($from, $now)) : $completed;
            $out[$key] = [
                'amount' => round((float) $items->sum('subtotal'), 2),
                'orders' => $items->pluck('order_id')->unique()->count(),
                'from'   => $from ?? $first,
                'to'     => $now,
            ];
        }

        return $out;
    }

    private function period(): array
    {
        $end = now();

        $start = match ($this->range) {
            '7d'  => now()->startOfDay()->subDays(6),
            '30d' => now()->startOfDay()->subDays(29),
            '90d' => now()->startOfDay()->subDays(89),
            '12m' => now()->startOfMonth()->subMonths(11),
        };

        $prevStart = match ($this->range) {
            '7d'  => $start->copy()->subDays(7),
            '30d' => $start->copy()->subDays(30),
            '90d' => $start->copy()->subDays(90),
            '12m' => $start->copy()->subMonths(12),
        };

        return [$start, $end, $prevStart];
    }

    private function kpis(Collection $current, Collection $previous, Collection $all, Collection $completed, Carbon $start, Carbon $end, Carbon $prevStart): array
    {
        $summary = function (Collection $rows) {
            $revenue = (float) $rows->sum('subtotal');
            $orders  = $rows->pluck('order_id')->unique()->count();

            return [
                'revenue'   => $revenue,
                'orders'    => $orders,
                'aov'       => $orders > 0 ? $revenue / $orders : 0.0,
                'units'     => (int) $rows->sum('qty'),
                'customers' => $rows->pluck('order.buyer_id')->unique()->count(),
            ];
        };

        $now  = $summary($current);
        $prev = $summary($previous);

        // Returning customers: buyers in this period who have completed 2+
        // orders with this seller up to the end of the period.
        $ordersPerBuyer = $completed->filter(fn ($i) => $i->completedOn->lte($end))
            ->unique('order_id')->countBy(fn ($i) => $i->order->buyer_id);
        $returning = $current->pluck('order.buyer_id')->unique()
            ->filter(fn ($buyerId) => ($ordersPerBuyer[$buyerId] ?? 0) >= 2)->count();

        // Completion rate: of the orders that finished in a period (completed
        // or cancelled), how many were completed. Open orders don't count
        // against the seller.
        $rate = function (Carbon $from, Carbon $to) use ($all) {
            $orders = $all->unique('order_id');
            $done = $orders->filter(fn ($i) => $i->order->status === 'completed'
                && ($i->order->completed_at ?? $i->order->updated_at)->between($from, $to))->count();
            $cancelled = $orders->filter(fn ($i) => $i->order->status === 'cancelled'
                && $i->order->updated_at->between($from, $to))->count();

            return ($done + $cancelled) > 0 ? round($done / ($done + $cancelled) * 100) : null;
        };

        $kpi = fn ($value, $before) => ['value' => $value, 'change' => $this->change($value, $before)];

        return [
            'revenue'    => $kpi($now['revenue'], $prev['revenue']),
            'orders'     => $kpi($now['orders'], $prev['orders']),
            'aov'        => $kpi($now['aov'], $prev['aov']),
            'units'      => $kpi($now['units'], $prev['units']),
            'customers'  => $kpi($now['customers'], $prev['customers']) + ['returning' => $returning],
            'completion' => [
                'value'  => $rate($start, $end),
                'change' => null,
                'before' => $rate($prevStart, $start->copy()->subSecond()),
            ],
        ];
    }

    /** % change vs the previous period; null when there's nothing to compare with. */
    private function change(float|int $now, float|int $before): ?float
    {
        if ($before == 0) {
            return null;
        }

        return round(($now - $before) / $before * 100, 1);
    }

    /** One bar per day (7d/30d), week (90d) or month (12m), zero-filled. */
    private function chart(Collection $current, Carbon $start, Carbon $end): array
    {
        [$step, $keyFormat] = match ($this->range) {
            '7d', '30d' => ['day', 'Y-m-d'],
            '90d'       => ['week', 'o-W'],
            '12m'       => ['month', 'Y-m'],
        };

        // Weeks start on Monday, so the first bar may begin a few days before
        // the period does; every sale inside the period still lands in a bar.
        $buckets = [];
        $cursor = $step === 'week' ? $start->copy()->startOfWeek() : $start->copy();
        for (; $cursor->lte($end); $cursor->add(1, $step)) {
            $key = $cursor->format($keyFormat);
            $buckets[$key] = [
                'key'     => $key,
                'label'   => match ($step) {
                    'day'   => $cursor->format($this->range === '7d' ? 'D' : 'M j'),
                    'week'  => $cursor->format('M j'),
                    'month' => $cursor->format('M'),
                },
                'tooltip' => match ($step) {
                    'day'   => $cursor->format('D, M j, Y'),
                    'week'  => __('seller.an_week_of', ['date' => $cursor->format('M j, Y')]),
                    'month' => $cursor->format('F Y'),
                },
                'revenue' => 0.0,
                'orders'  => 0,
            ];
        }

        foreach ($current->groupBy(fn ($i) => $i->completedOn->format($keyFormat)) as $key => $rows) {
            if (isset($buckets[$key])) {
                $buckets[$key]['revenue'] = (float) $rows->sum('subtotal');
                $buckets[$key]['orders']  = $rows->pluck('order_id')->unique()->count();
            }
        }

        return array_values($buckets);
    }

    /** Open orders right now and the money waiting in them. */
    private function pipeline(Collection $items): array
    {
        $out = [];
        foreach (['pending', 'confirmed', 'ready'] as $status) {
            $rows = $items->filter(fn ($i) => $i->order->status === $status);
            $out[$status] = $rows->pluck('order_id')->unique()->count();
        }

        $out['value'] = (float) $items->filter(fn ($i) => in_array($i->order->status, ['pending', 'confirmed', 'ready'], true))->sum('subtotal');

        return $out;
    }

    private function fulfillment(Collection $current): array
    {
        $orders = $current->unique('order_id');
        $delivery = $orders->filter(fn ($i) => $i->order->fulfillment_method === 'delivery')->count();

        return ['pickup' => $orders->count() - $delivery, 'delivery' => $delivery];
    }

    /** Revenue by day of week (Mon..Sun) for the period. */
    private function weekdays(Collection $current): array
    {
        $byDay = $current->groupBy(fn ($i) => $i->completedOn->dayOfWeekIso)->map(fn ($rows) => (float) $rows->sum('subtotal'));

        return collect(range(1, 7))->map(fn ($d) => [
            'label'   => Carbon::now()->startOfWeek()->addDays($d - 1)->format('D'),
            'revenue' => $byDay[$d] ?? 0.0,
        ])->all();
    }

    /** Best sellers by revenue, with how often their page was viewed. */
    private function topProducts(Collection $current, Carbon $start, Carbon $end): array
    {
        $totalRevenue = (float) $current->sum('subtotal');
        $views = $this->viewsByProduct($start, $end);

        return $current->groupBy('product_id')
            ->map(function ($rows, $productId) use ($totalRevenue, $views) {
                $revenue = (float) $rows->sum('subtotal');
                $orders  = $rows->pluck('order_id')->unique()->count();
                $viewed  = $views[$productId] ?? 0;

                return [
                    'id'         => (int) $productId,
                    'name'       => $rows->first()->product?->name_en ?? '—',
                    'units'      => (int) $rows->sum('qty'),
                    'orders'     => $orders,
                    'revenue'    => $revenue,
                    'share'      => $totalRevenue > 0 ? round($revenue / $totalRevenue * 100) : 0,
                    'views'      => $viewed,
                    'conversion' => $viewed > 0 ? round(min(100, $orders / $viewed * 100), 1) : null,
                ];
            })
            ->sortByDesc('revenue')
            ->take(8)
            ->values()
            ->all();
    }

    /** Active products people looked at in this period but nobody bought. */
    private function viewedNotSelling(Collection $current, Carbon $start, Carbon $end): array
    {
        $sold = $current->pluck('product_id')->unique()->all();

        return collect($this->viewsByProduct($start, $end))
            ->reject(fn ($views, $productId) => in_array($productId, $sold))
            ->filter(fn ($views) => $views >= 3)
            ->sortDesc()
            ->take(5)
            ->map(fn ($views, $productId) => ['id' => $productId, 'views' => $views])
            ->pipe(function ($rows) {
                $names = Product::whereIn('id', $rows->keys())->where('active', true)->pluck('name_en', 'id');

                return $rows->filter(fn ($r) => isset($names[$r['id']]))
                    ->map(fn ($r) => $r + ['name' => $names[$r['id']]])
                    ->values()
                    ->all();
            });
    }

    /** @return array<int, int> product_id => views */
    private function viewsByProduct(Carbon $start, Carbon $end): array
    {
        return $this->cache['views'] ??= ProductView::query()
            ->whereIn('product_id', Product::where('seller_id', $this->seller->id)->select('id'))
            ->whereBetween('viewed_at', [$start, $end])
            ->get(['product_id'])
            ->countBy('product_id')
            ->all();
    }

    /**
     * Days of stock left at the recent selling pace: units ordered in the
     * last 30 days (any order not cancelled — stock leaves at checkout) per
     * day. Shows what's out, nearly out, or will run out within 2 weeks.
     */
    private function restock(Collection $items): array
    {
        $since = now()->subDays(30);
        $demand = $items->filter(fn ($i) => $i->order->status !== 'cancelled' && $i->order->created_at->gte($since))
            ->groupBy('product_id')->map(fn ($rows) => $rows->sum('qty') / 30);

        return Product::where('seller_id', $this->seller->id)
            ->where('active', true)
            ->get(['id', 'name_en', 'stock'])
            ->map(function ($p) use ($demand) {
                $perDay = (float) ($demand[$p->id] ?? 0);

                return [
                    'id'       => $p->id,
                    'name'     => $p->name_en,
                    'stock'    => (int) $p->stock,
                    'perDay'   => round($perDay, 1),
                    'daysLeft' => $perDay > 0 ? (int) floor($p->stock / $perDay) : null,
                ];
            })
            ->filter(fn ($p) => $p['stock'] <= 5 || ($p['daysLeft'] !== null && $p['daysLeft'] <= 14))
            ->sortBy(fn ($p) => [$p['stock'] > 0 ? 1 : 0, $p['daysLeft'] ?? PHP_INT_MAX, $p['stock']])
            ->values()
            ->all();
    }

    /** Approved reviews only (the same ones buyers see). */
    private function ratings(): array
    {
        $reviews = Review::where('approved', true)
            ->whereHas('product', fn ($q) => $q->where('seller_id', $this->seller->id))
            ->pluck('rating');

        return [
            'average'      => $reviews->isNotEmpty() ? round($reviews->avg(), 1) : null,
            'count'        => $reviews->count(),
            'distribution' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => $reviews->filter(fn ($r) => (int) $r === $star)->count()])->all(),
        ];
    }
}
