<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Seller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reports module (panel revision): sales, earnings, product and seller
 * reports for a period — on screen, printed, and as CSV. Admins see the
 * whole marketplace (optionally one town or one seller); a seller sees only
 * their own line items.
 *
 * Same rules as SellerAnalytics and Commission so every page agrees:
 *   - A sale is a line item on a COMPLETED order, dated by completion
 *     (completed_at, else the last update), in the site timezone.
 *   - Gross sales = order_items.subtotal (item prices). Delivery fees are
 *     shown separately (admin only) — they are never seller earnings.
 *   - Commission = order_items.commission_amount (rate copied at checkout);
 *     seller net = gross − commission.
 *   - Orders are counted once per checkout (distinct order_id).
 * The "orders" and "order_list" reports are the exception: they cover
 * orders *placed* in the period, by status, including pending and cancelled
 * ones. Optional filters: one product (every report) and one order status
 * (the two order reports). "municipalities" (admin) is the marketplace by
 * town: sellers' town, orders placed and cancelled, and completed sales.
 */
class SalesReport
{
    public const TYPES = ['sales', 'earnings', 'products', 'orders', 'order_list', 'sellers', 'municipalities'];

    /** Types a seller may run (sellers and municipalities are marketplace-wide). */
    public const SELLER_TYPES = ['sales', 'earnings', 'products', 'orders', 'order_list'];

    public const ORDER_STATUSES = ['pending', 'confirmed', 'ready', 'completed', 'cancelled'];

    /** Reports the order-status filter applies to (the others are completed sales by definition). */
    public const STATUS_FILTERED = ['orders', 'order_list'];

    private ?Collection $sales = null;

    public function __construct(
        private ?Carbon $start,
        private Carbon $end,
        private ?Seller $seller = null,
        private ?string $municipality = null,
        private ?int $productId = null,
        private ?string $orderStatus = null,
    ) {
        if (! in_array($this->municipality, Seller::MUNICIPALITIES, true)) {
            $this->municipality = null;
        }
        if (! in_array($this->orderStatus, self::ORDER_STATUSES, true)) {
            $this->orderStatus = null;
        }
        $this->productId = $this->productId ?: null;
    }

    /**
     * One report as a table — shared by the screen, the print view and the
     * CSV, so all three always show the same thing. Column kinds: date,
     * datetime, text, int, money, payment, fulfillment, status. Totals are
     * given for int/money columns.
     *
     * @return array{columns: array<string, string>, rows: Collection, totals: array<string, float|int>}
     */
    public function table(string $type, bool $admin): array
    {
        $type = in_array($type, $admin ? self::TYPES : self::SELLER_TYPES, true) ? $type : 'sales';

        [$columns, $rows] = match ($type) {
            'earnings' => [
                ['date' => 'date', 'orders' => 'int', 'units' => 'int', 'gross' => 'money', 'commission' => 'money', 'net' => 'money'],
                $this->dailyRows(),
            ],
            'products' => [
                ['product' => 'text', 'category' => 'text'] + ($admin ? ['seller' => 'text'] : [])
                    + ['orders' => 'int', 'units' => 'int', 'gross' => 'money', 'commission' => 'money', 'net' => 'money'],
                $this->productRows(),
            ],
            'sellers' => [
                ['seller' => 'text', 'town' => 'text', 'orders' => 'int', 'units' => 'int', 'gross' => 'money', 'commission' => 'money', 'net' => 'money'],
                $this->sellerRows(),
            ],
            'orders' => [
                ['status' => 'status', 'orders' => 'int', 'units' => 'int', 'value' => 'money'],
                $this->orderStatusRows(),
            ],
            'order_list' => [
                ['date' => 'datetime', 'order_number' => 'text', 'buyer' => 'text'] + ($admin ? ['seller' => 'text', 'town' => 'text'] : [])
                    + ['items' => 'text', 'units' => 'int', 'status' => 'status', 'payment' => 'payment', 'fulfillment' => 'fulfillment', 'value' => 'money'],
                $this->orderListRows(),
            ],
            'municipalities' => [
                ['town' => 'text', 'sellers' => 'int', 'placed' => 'int', 'cancelled' => 'int', 'orders' => 'int', 'units' => 'int',
                 'gross' => 'money', 'commission' => 'money', 'net' => 'money'],
                $this->municipalityRows(),
            ],
            default => [
                ['date' => 'datetime', 'order_number' => 'text', 'buyer' => 'text'] + ($admin ? ['seller' => 'text'] : [])
                    + ['items' => 'text', 'units' => 'int', 'payment' => 'payment', 'fulfillment' => 'fulfillment',
                       'gross' => 'money', 'commission' => 'money', 'net' => 'money'],
                $this->salesRows(),
            ],
        };

        $totals = [];
        foreach ($columns as $key => $kind) {
            if (in_array($kind, ['int', 'money'], true)) {
                $totals[$key] = $kind === 'money' ? round((float) $rows->sum($key), 2) : (int) $rows->sum($key);
            }
        }

        return ['type' => $type, 'columns' => $columns, 'rows' => $rows, 'totals' => $totals];
    }

    /** Line items of completed orders in the period, with completedOn set. */
    public function sales(): Collection
    {
        return $this->sales ??= OrderItem::query()
            ->whereNotNull('seller_id')
            ->when($this->seller, fn ($q) => $q->where('seller_id', $this->seller->id))
            ->when($this->municipality, fn ($q) => $q->whereHas('seller', fn ($s) => $s->where('municipality', $this->municipality)))
            ->when($this->productId, fn ($q) => $q->where('product_id', $this->productId))
            ->completedBetween($this->start, $this->end)
            ->with([
                'order:id,order_number,buyer_id,status,payment_method,fulfillment_method,delivery_fee,completed_at,updated_at,created_at',
                'order.buyer:id,name',
                'product' => fn ($q) => $q->withTrashed()->select('id', 'name_en', 'name_bisaya', 'category_id'),
                'product.category:id,name_en',
                'seller:id,business_name,municipality',
            ])
            ->get()
            ->each(fn ($i) => $i->completedOn = $i->order->completed_at ?? $i->order->updated_at)
            ->sortByDesc('completedOn')
            ->values();
    }

    public function summary(): array
    {
        $sales = $this->sales();
        $orderIds = $sales->pluck('order_id')->unique();
        $gross = round((float) $sales->sum('subtotal'), 2);
        $commission = round((float) $sales->sum('commission_amount'), 2);
        $orders = $orderIds->count();

        // Delivery fees belong to logistics; one fee per order.
        $deliveryFees = round((float) $sales->unique('order_id')->sum(fn ($i) => (float) $i->order->delivery_fee), 2);

        $byPayment = $sales->groupBy(fn ($i) => $i->order->payment_method ?: 'cod')
            ->map(fn ($rows) => ['orders' => $rows->pluck('order_id')->unique()->count(), 'gross' => round((float) $rows->sum('subtotal'), 2)]);
        $byFulfillment = $sales->groupBy(fn ($i) => $i->order->fulfillment_method ?: 'pickup')
            ->map(fn ($rows) => ['orders' => $rows->pluck('order_id')->unique()->count(), 'gross' => round((float) $rows->sum('subtotal'), 2)]);

        return [
            'orders' => $orders,
            'units' => (int) $sales->sum('qty'),
            'gross' => $gross,
            'commission' => $commission,
            'net' => round($gross - $commission, 2),
            'delivery_fees' => $deliveryFees,
            'average_order' => $orders ? round($gross / $orders, 2) : 0.0,
            'by_payment' => $byPayment->all(),
            'by_fulfillment' => $byFulfillment->all(),
        ];
    }

    /** One row per completed order (this seller's part only, for a seller). */
    public function salesRows(): Collection
    {
        return $this->sales()->groupBy('order_id')->map(function (Collection $items) {
            $first = $items->first();
            $gross = round((float) $items->sum('subtotal'), 2);
            $commission = round((float) $items->sum('commission_amount'), 2);

            return [
                'date' => $first->completedOn,
                'order_number' => $first->order->order_number,
                'buyer' => $first->order->buyer?->name ?? '—',
                'seller' => $first->seller?->business_name ?? '—',
                'items' => $items->map(fn ($i) => ($i->product?->localized_name ?? '—') . ' ×' . $i->qty)->implode(', '),
                'units' => (int) $items->sum('qty'),
                'payment' => $first->order->payment_method ?: 'cod',
                'fulfillment' => $first->order->fulfillment_method ?: 'pickup',
                'gross' => $gross,
                'commission' => $commission,
                'net' => round($gross - $commission, 2),
            ];
        })->values();
    }

    /** Earnings per day, newest first; days with no sales are left out. */
    public function dailyRows(): Collection
    {
        return $this->sales()
            ->groupBy(fn ($i) => $i->completedOn->copy()->timezone(config('app.timezone'))->toDateString())
            ->map(fn (Collection $items, string $day) => [
                'date' => Carbon::parse($day),
                'orders' => $items->pluck('order_id')->unique()->count(),
                'units' => (int) $items->sum('qty'),
                'gross' => round((float) $items->sum('subtotal'), 2),
                'commission' => round((float) $items->sum('commission_amount'), 2),
                'net' => round((float) $items->sum('subtotal') - (float) $items->sum('commission_amount'), 2),
            ])
            ->sortByDesc('date')
            ->values();
    }

    /** Best sellers first. */
    public function productRows(): Collection
    {
        return $this->sales()->groupBy('product_id')->map(function (Collection $items) {
            $first = $items->first();

            return [
                'product' => $first->product?->localized_name ?? '—',
                'category' => $first->product?->category?->name_en ?? '—',
                'seller' => $first->seller?->business_name ?? '—',
                'orders' => $items->pluck('order_id')->unique()->count(),
                'units' => (int) $items->sum('qty'),
                'gross' => round((float) $items->sum('subtotal'), 2),
                'commission' => round((float) $items->sum('commission_amount'), 2),
                'net' => round((float) $items->sum('subtotal') - (float) $items->sum('commission_amount'), 2),
            ];
        })->sortByDesc('gross')->values();
    }

    /** Admin: one row per seller, highest sales first. */
    public function sellerRows(): Collection
    {
        return $this->sales()->groupBy('seller_id')->map(function (Collection $items) {
            $seller = $items->first()->seller;
            $gross = round((float) $items->sum('subtotal'), 2);
            $commission = round((float) $items->sum('commission_amount'), 2);

            return [
                'seller' => $seller?->business_name ?? '—',
                'town' => $seller?->municipality ?? '—',
                'orders' => $items->pluck('order_id')->unique()->count(),
                'units' => (int) $items->sum('qty'),
                'gross' => $gross,
                'commission' => $commission,
                'net' => round($gross - $commission, 2),
            ];
        })->sortByDesc('gross')->values();
    }

    /**
     * Orders *placed* in the period by status (pending → cancelled), with
     * their item value — what's still in the pipeline and what was lost.
     */
    public function orderStatusRows(): Collection
    {
        // Totals per status straight from the database (one grouped query).
        $totals = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereNotNull('order_items.seller_id')
            ->when($this->seller, fn ($q) => $q->where('order_items.seller_id', $this->seller->id))
            ->when($this->municipality, fn ($q) => $q->whereHas('seller', fn ($s) => $s->where('municipality', $this->municipality)))
            ->when($this->productId, fn ($q) => $q->where('order_items.product_id', $this->productId))
            ->when($this->start, fn ($w) => $w->where('orders.created_at', '>=', $this->start))
            ->where('orders.created_at', '<=', $this->end)
            ->groupBy('orders.status')
            ->selectRaw('orders.status as status, COUNT(DISTINCT order_items.order_id) as orders, SUM(order_items.qty) as units, SUM(order_items.subtotal) as value')
            ->get()
            ->keyBy('status');

        return collect($this->orderStatus ? [$this->orderStatus] : self::ORDER_STATUSES)->map(fn ($status) => [
            'status' => $status,
            'orders' => (int) ($totals[$status]->orders ?? 0),
            'units' => (int) ($totals[$status]->units ?? 0),
            'value' => round((float) ($totals[$status]->value ?? 0), 2),
        ]);
    }

    /**
     * Every order placed in the period (this seller's part only, for a
     * seller), newest first — optionally one status and one product.
     */
    public function orderListRows(): Collection
    {
        $items = OrderItem::query()
            ->whereNotNull('seller_id')
            ->when($this->seller, fn ($q) => $q->where('seller_id', $this->seller->id))
            ->when($this->municipality, fn ($q) => $q->whereHas('seller', fn ($s) => $s->where('municipality', $this->municipality)))
            ->when($this->productId, fn ($q) => $q->where('product_id', $this->productId))
            ->whereHas('order', fn ($o) => $o
                ->when($this->start, fn ($w) => $w->where('created_at', '>=', $this->start))
                ->where('created_at', '<=', $this->end)
                ->when($this->orderStatus, fn ($w) => $w->where('status', $this->orderStatus)))
            ->with([
                'order:id,order_number,buyer_id,status,payment_method,fulfillment_method,created_at',
                'order.buyer:id,name',
                'product' => fn ($q) => $q->withTrashed()->select('id', 'name_en', 'name_bisaya'),
                'seller:id,business_name,municipality',
            ])
            ->get();

        return $items->groupBy('order_id')->map(function (Collection $lines) {
            $first = $lines->first();

            return [
                'date' => $first->order->created_at,
                'order_number' => $first->order->order_number,
                'buyer' => $first->order->buyer?->name ?? '—',
                'seller' => $first->seller?->business_name ?? '—',
                'town' => $first->seller?->municipality ?? '—',
                'items' => $lines->map(fn ($i) => ($i->product?->localized_name ?? '—') . ' ×' . $i->qty)->implode(', '),
                'units' => (int) $lines->sum('qty'),
                'status' => $first->order->status,
                'payment' => $first->order->payment_method ?: 'cod',
                'fulfillment' => $first->order->fulfillment_method ?: 'pickup',
                'value' => round((float) $lines->sum('subtotal'), 2),
            ];
        })->sortByDesc('date')->values();
    }

    /**
     * Admin: the marketplace by town (the seller's municipality) — sellers
     * with sales, orders placed and cancelled in the period, and completed
     * sales with commission. Every service town is listed, even with no sales.
     */
    public function municipalityRows(): Collection
    {
        $placed = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('sellers', 'sellers.id', '=', 'order_items.seller_id')
            ->whereNull('orders.deleted_at')
            ->when($this->seller, fn ($q) => $q->where('order_items.seller_id', $this->seller->id))
            ->when($this->productId, fn ($q) => $q->where('order_items.product_id', $this->productId))
            ->when($this->start, fn ($w) => $w->where('orders.created_at', '>=', $this->start))
            ->where('orders.created_at', '<=', $this->end)
            ->groupBy('sellers.municipality')
            ->selectRaw('sellers.municipality as town, COUNT(DISTINCT order_items.order_id) as placed, COUNT(DISTINCT CASE WHEN orders.status = ? THEN order_items.order_id END) as cancelled', ['cancelled'])
            ->get()
            ->keyBy(fn ($r) => $r->town ?? '');

        $sales = $this->sales()->groupBy(fn ($i) => $i->seller?->municipality ?? '');
        $towns = collect($this->municipality ? [$this->municipality] : Seller::MUNICIPALITIES);
        if (! $this->municipality && ($sales->has('') || $placed->has(''))) {
            $towns->push('');
        }

        return $towns->map(function (string $town) use ($placed, $sales) {
            $items = $sales[$town] ?? collect();
            $gross = round((float) $items->sum('subtotal'), 2);
            $commission = round((float) $items->sum('commission_amount'), 2);

            return [
                'town' => $town === '' ? 'No town set' : $town,
                'sellers' => $items->pluck('seller_id')->unique()->count(),
                'placed' => (int) ($placed[$town]->placed ?? 0),
                'cancelled' => (int) ($placed[$town]->cancelled ?? 0),
                'orders' => $items->pluck('order_id')->unique()->count(),
                'units' => (int) $items->sum('qty'),
                'gross' => $gross,
                'commission' => $commission,
                'net' => round($gross - $commission, 2),
            ];
        })->values();
    }

    /** Admin "orders" report extra: cancellation rate of orders placed in the period. */
    public static function cancellationRate(Collection $statusRows): ?int
    {
        $total = $statusRows->sum('orders');

        return $total ? (int) round($statusRows->firstWhere('status', 'cancelled')['orders'] / $total * 100) : null;
    }
}
