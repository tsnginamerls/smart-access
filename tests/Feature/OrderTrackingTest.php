<?php

namespace Tests\Feature;

use App\Livewire\BuyerOrderDetail;
use App\Livewire\BuyerOrders;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerOrderFulfillmentService;
use App\Support\OrderEta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TikTok-style buyer order tabs (Order::scopeInBuyerTab) and the estimated
 * arrival shown once the seller confirms (App\Support\OrderEta).
 */
class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Seller $seller;
    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-08 10:00', config('app.timezone')));

        $this->seller = Seller::create(['lgu_verified' => true, 
            'user_id' => User::factory()->create(['role' => 'seller'])->id,
            'business_name' => 'Stall', 'municipality' => 'Cantilan',
        ]);
        $this->buyer = User::factory()->create(['role' => 'buyer']);
    }

    private function order(array $attrs = [], string $itemStatus = 'pending'): Order
    {
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $this->seller->id, 'category_id' => $category->id,
            'name_en' => 'Product ' . uniqid(), 'price' => 50, 'stock' => 10, 'active' => true,
        ]);
        $order = Order::create(array_merge([
            'buyer_id' => $this->buyer->id, 'status' => 'pending', 'payment_method' => 'cod',
            'subtotal' => 50, 'total' => 50, 'fulfillment_method' => 'pickup',
        ], $attrs));
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $this->seller->id,
            'qty' => 1, 'unit_price' => 50, 'subtotal' => 50, 'seller_status' => $itemStatus,
        ]);

        return $order;
    }

    private function idsInTab(string $tab): array
    {
        return Order::where('buyer_id', $this->buyer->id)->inBuyerTab($tab)->orderBy('id')->pluck('id')->all();
    }

    // ── Tabs ────────────────────────────────────────────────────────────

    public function test_orders_land_in_the_right_tabs(): void
    {
        $unpaidGcash = $this->order(['payment_method' => 'gcash', 'payment_status' => 'unpaid']);
        $paidGcash = $this->order(['payment_method' => 'gcash', 'payment_status' => 'paid', 'status' => 'confirmed']);
        $cash = $this->order();
        $bank = $this->order(['payment_method' => 'bank_transfer']);
        $ready = $this->order(['status' => 'ready']);
        $done = $this->order(['status' => 'completed']);
        $cancelled = $this->order(['status' => 'cancelled']);

        $this->assertSame([$unpaidGcash->id], $this->idsInTab('to_pay'));
        $this->assertSame([$paidGcash->id, $cash->id, $bank->id], $this->idsInTab('to_ship'));
        $this->assertSame([$ready->id], $this->idsInTab('to_receive'));
        $this->assertSame([$done->id], $this->idsInTab('to_review'));
        $this->assertSame([$done->id], $this->idsInTab('completed'));
        $this->assertSame([$cancelled->id], $this->idsInTab('cancelled'));
        $this->assertCount(7, $this->idsInTab('all'));
    }

    public function test_a_reviewed_order_leaves_to_review_but_stays_completed(): void
    {
        $done = $this->order(['status' => 'completed']);
        Review::create([
            'product_id' => $done->items->first()->product_id, 'user_id' => $this->buyer->id,
            'order_id' => $done->id, 'rating' => 5,
        ]);

        $this->assertSame([], $this->idsInTab('to_review'));
        $this->assertSame([$done->id], $this->idsInTab('completed'));
    }

    public function test_reported_orders_show_under_issues(): void
    {
        $reported = $this->order(['status' => 'completed']);
        $this->order(['status' => 'completed']);
        OrderDispute::create(['order_id' => $reported->id, 'raised_by' => $this->buyer->id, 'reason' => 'Damaged']);

        $this->assertSame([$reported->id], $this->idsInTab('issues'));
    }

    public function test_the_orders_page_filters_by_tab_and_ignores_unknown_values(): void
    {
        $ready = $this->order(['status' => 'ready']);
        $pending = $this->order();

        Livewire::actingAs($this->buyer)->test(BuyerOrders::class)
            ->set('filter', 'to_receive')
            ->assertSee($ready->order_number)
            ->assertDontSee($pending->order_number)
            ->set('filter', 'nonsense')
            ->assertSet('filter', 'all')
            ->assertSee($pending->order_number);
    }

    public function test_tab_counts(): void
    {
        $this->order(['payment_method' => 'gcash', 'payment_status' => 'unpaid']);
        $this->order();
        $this->order(['status' => 'ready']);

        $counts = BuyerOrders::tabCounts($this->buyer->id);

        $this->assertSame(3, $counts['all']);
        $this->assertSame(1, $counts['to_pay']);
        $this->assertSame(1, $counts['to_ship']);
        $this->assertSame(1, $counts['to_receive']);
        $this->assertSame(0, $counts['to_review']);
    }

    // ── Seller confirmation + estimated arrival ─────────────────────────

    public function test_seller_confirmation_is_stamped_once_all_items_are_confirmed(): void
    {
        $order = $this->order();
        $this->assertNull($order->estimatedArrival());

        app(SellerOrderFulfillmentService::class)->confirmOrder($order->id, $this->seller);

        $order->refresh();
        $this->assertTrue($order->seller_confirmed_at->equalTo(now()));
        $this->assertSame('confirmed', $order->status);

        // Later updates never move the clock.
        Carbon::setTestNow(now()->addDay());
        app(SellerOrderFulfillmentService::class)->markOrderReady($order->id, $this->seller);
        $this->assertTrue($order->fresh()->seller_confirmed_at->equalTo(now()->subDay()));
    }

    public function test_the_api_seller_flow_stamps_confirmation_too(): void
    {
        $order = $this->order();

        $this->actingAs($this->seller->user, 'sanctum')
            ->putJson('/api/seller/orders/' . $order->items->first()->id . '/status', ['seller_status' => 'confirmed'])
            ->assertSuccessful();

        $this->assertNotNull($order->fresh()->seller_confirmed_at);
    }

    public function test_pickup_eta_is_one_to_two_days_after_confirmation(): void
    {
        $order = $this->order(['seller_confirmed_at' => now()]);
        $eta = OrderEta::for($order);

        $this->assertSame('pickup', $eta['kind']);
        $this->assertSame('2026-10-09', $eta['from']->toDateString());
        $this->assertSame('2026-10-10', $eta['to']->toDateString());
        $this->assertSame('Oct 9 – Oct 10', OrderEta::formatRange($eta['from'], $eta['to']));
    }

    public function test_a_scheduled_pickup_date_is_used_as_is(): void
    {
        $order = $this->order(['seller_confirmed_at' => now(), 'scheduled_pickup_at' => now()->addDays(5)->setTime(9, 0)]);
        $eta = OrderEta::for($order);

        $this->assertSame('2026-10-13', $eta['from']->toDateString());
        $this->assertTrue($eta['from']->isSameDay($eta['to']));
    }

    public function test_delivery_eta_depends_on_same_town_or_cross_town(): void
    {
        $local = $this->order(['fulfillment_method' => 'delivery', 'delivery_address' => 'Purok 1, Brgy. Magosilom, Cantilan, Surigao del Sur', 'seller_confirmed_at' => now()]);
        $cross = $this->order(['fulfillment_method' => 'delivery', 'delivery_address' => 'Purok 2, Brgy. Bon-ot, Lanuza, Surigao del Sur', 'seller_confirmed_at' => now()]);

        $l = OrderEta::for($local);
        $this->assertTrue($l['local']);
        $this->assertSame(['2026-10-09', '2026-10-10'], [$l['from']->toDateString(), $l['to']->toDateString()]);

        $c = OrderEta::for($cross);
        $this->assertFalse($c['local']);
        $this->assertSame(['2026-10-10', '2026-10-11'], [$c['from']->toDateString(), $c['to']->toDateString()]);
    }

    public function test_eta_days_come_from_config_and_bad_values_fall_back(): void
    {
        $order = $this->order(['seller_confirmed_at' => now()]);

        config(['services.eta_pickup_days' => '3']);
        $this->assertSame('2026-10-11', OrderEta::for($order)['to']->toDateString());

        config(['services.eta_pickup_days' => 'soon']);
        $this->assertSame('2026-10-10', OrderEta::for($order)['to']->toDateString());
    }

    public function test_no_eta_for_cancelled_orders(): void
    {
        $this->assertNull(OrderEta::for($this->order(['status' => 'cancelled', 'seller_confirmed_at' => now()])));
    }

    public function test_the_order_page_shows_the_estimate_at_the_top(): void
    {
        $waiting = $this->order();
        Livewire::actingAs($this->buyer)->test(BuyerOrderDetail::class, ['order' => $waiting])
            ->assertSee(__('buyer.eta_waiting_confirmation'));

        $confirmed = $this->order(['status' => 'confirmed', 'seller_confirmed_at' => now()]);
        Livewire::actingAs($this->buyer)->test(BuyerOrderDetail::class, ['order' => $confirmed])
            ->assertSee(__('buyer.eta_pickup'))
            ->assertSee('Oct 9 – Oct 10');

        $ready = $this->order(['status' => 'ready', 'seller_confirmed_at' => now()]);
        Livewire::actingAs($this->buyer)->test(BuyerOrderDetail::class, ['order' => $ready])
            ->assertSee(__('buyer.eta_ready_pickup_now'));
    }

    public function test_a_completed_order_page_offers_rating_until_reviewed(): void
    {
        $done = $this->order(['status' => 'completed', 'completed_at' => now()]);

        Livewire::actingAs($this->buyer)->test(BuyerOrderDetail::class, ['order' => $done])
            ->assertSee(__('reviews.write'));

        Review::create([
            'product_id' => $done->items->first()->product_id, 'user_id' => $this->buyer->id,
            'order_id' => $done->id, 'rating' => 4,
        ]);

        Livewire::actingAs($this->buyer)->test(BuyerOrderDetail::class, ['order' => $done->fresh()])
            ->assertSee(__('reviews.edit'))
            ->assertDontSee(__('reviews.write'));
    }
}
