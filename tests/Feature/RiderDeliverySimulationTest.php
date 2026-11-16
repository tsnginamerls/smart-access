<?php

namespace Tests\Feature;

use App\Livewire\AdminRiders;
use App\Livewire\BuyerCart;
use App\Livewire\RiderDashboard;
use App\Livewire\SellerOrders;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\UserNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Order-to-rider delivery simulation (panel feedback items 10-11). Covers
 * the full vertical slice: checkout chooses delivery, the seller assigns a
 * rider, the rider advances the delivery stage-by-stage, and the buyer sees
 * a tracker — all additive to (never replacing) the existing pickup+OTP flow.
 */
class RiderDeliverySimulationTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 10, float $price = 100): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Test Product', 'price' => $price, 'stock' => $stock, 'active' => true,
        ]);

        return [$product, $seller, $sellerUser];
    }

    private function makeDeliveryOrder(Seller $seller, ?User $rider = null, ?string $deliveryStatus = 'assigned'): Order
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        [$product] = $this->makeProduct();

        $order = Order::create([
            'buyer_id' => $buyer->id,
            'status' => 'ready',
            'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery',
            'delivery_address' => '123 Test St, Test Barangay',
            'rider_id' => $rider?->id,
            'delivery_status' => $rider ? $deliveryStatus : null,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);

        return $order;
    }

    public function test_the_route_label_follows_the_delivery_address_not_the_buyers_home_town(): void
    {
        [, $seller] = $this->makeProduct();
        $seller->forceFill(['municipality' => 'Carrascal'])->save();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'phone' => '09179990000']);
        $order = $this->makeDeliveryOrder($seller, $rider);
        $order->buyer->forceFill(['municipality' => 'Carrascal'])->save();
        $order->forceFill(['delivery_address' => 'Purok 1, San Juan, Madrid, Surigao del Sur'])->save();
        $order->items()->first()->product->forceFill(['seller_id' => $seller->id])->save();

        Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->assertSee(__('delivery.route_cross_town'))
            ->assertDontSee(__('delivery.route_local'));
    }

    // ---- Checkout ----

    public function test_checking_out_with_delivery_creates_an_order_with_a_delivery_address_and_no_pickup_point(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryPurok', 'Purok 3')
            ->set('deliveryStreet', 'Sample Ave')
            ->set('deliveryBarangay', 'Magosilom (Pob.)')
            ->set('deliveryMunicipality', 'Cantilan')
            ->call('checkout');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame('delivery', $order->fulfillment_method);
        $this->assertStringContainsString('Purok 3', $order->delivery_address);
        $this->assertStringContainsString('Sample Ave', $order->delivery_address);
        $this->assertStringContainsString('Brgy. Magosilom (Pob.)', $order->delivery_address);
        $this->assertStringContainsString('Cantilan', $order->delivery_address);
        $this->assertNull($order->pickup_point_id);
    }

    public function test_checking_out_with_delivery_but_no_address_is_blocked(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryPurok', '')
            ->set('deliveryBarangay', '')
            ->set('deliveryMunicipality', '')
            ->call('checkout')
            ->assertSet('message', 'Please fill in Purok, Barangay, and Municipality before placing your order.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pickup_checkout_is_completely_unaffected(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);
        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->call('checkout');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame('pickup', $order->fulfillment_method);
        $this->assertNull($order->delivery_address);
        $this->assertNull($order->pickup_point_id);
    }

    // ---- The system picks the rider (no manual assignment) ----

    public function test_a_waiting_delivery_order_gets_a_rider_when_one_comes_online(): void
    {
        [$product, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'offline', 'rider_guidelines_accepted_at' => now()]);
        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);

        // Nobody available yet: the order waits.
        $this->artisan('deliveries:assign-riders')->assertSuccessful();
        $this->assertNull($order->fresh()->rider_id);

        // The rider switches to "available" from their dashboard.
        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('setAvailability', 'available');

        $order->refresh();
        $this->assertSame($rider->id, $order->rider_id);
        $this->assertSame('assigned', $order->delivery_status);
    }

    public function test_the_scheduled_sweep_never_assigns_non_riders_offline_riders_or_pickup_orders(): void
    {
        [$product, $seller] = $this->makeProduct();
        User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_status' => 'available']);
        User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'offline']);
        $delivery = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        $pickup = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'ready', 'subtotal' => 100, 'total' => 100, 'fulfillment_method' => 'pickup',
        ]);
        foreach ([$delivery, $pickup] as $o) {
            OrderItem::create([
                'order_id' => $o->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
                'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
            ]);
        }

        $this->artisan('deliveries:assign-riders')->assertSuccessful();
        $this->assertNull($delivery->fresh()->rider_id);

        $available = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available']);
        $this->artisan('deliveries:assign-riders')->assertSuccessful();

        $this->assertSame($available->id, $delivery->fresh()->rider_id);
        $this->assertNull($pickup->fresh()->rider_id);
    }

    public function test_the_seller_sees_an_automatic_finding_a_rider_status_not_a_manual_picker(): void
    {
        [$product, $seller, $sellerUser] = $this->makeProduct();
        User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'offline']);
        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);

        Livewire::actingAs($sellerUser)
            ->test(SellerOrders::class)
            ->set('filter', 'ready')
            ->assertSee(__('delivery.no_rider_online'))
            ->assertDontSee(__('delivery.assign_rider_button'));

        $this->assertNull($order->fresh()->rider_id, 'an offline rider is never given a delivery');
    }

    public function test_the_rider_sees_each_delivery_by_its_product_names(): void
    {
        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider);

        Livewire::actingAs($rider)
            ->test(RiderDashboard::class)
            ->assertSee('Test Product ×1')
            ->assertSee('#' . $order->order_number);
    }

    public function test_the_sellers_orders_page_gives_a_waiting_delivery_to_a_rider_who_is_now_online(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify');

        [$product, $seller, $sellerUser] = $this->makeProduct();
        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);
        // Came online without the order being picked up (e.g. no scheduler running).
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available']);

        Livewire::actingAs($sellerUser)
            ->test(SellerOrders::class)
            ->set('filter', 'ready')
            ->assertDontSee(__('delivery.no_rider_online'))
            ->assertDontSee(__('delivery.finding_rider'));

        $this->assertSame($rider->id, $order->fresh()->rider_id);
        $this->assertSame('assigned', $order->fresh()->delivery_status);
    }

    // ---- Auto-assign the best available rider (municipality match, then least-busy) ----

    public function test_marking_ready_auto_assigns_the_sole_available_rider_in_the_sellers_municipality(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->once();

        [$product, $seller, $sellerUser] = $this->makeProduct();
        $seller->update(['municipality' => 'Cantilan']);
        $rider = User::factory()->create([
            'role' => 'buyer', 'is_rider' => true,
            'rider_status' => 'available', 'municipality' => 'Cantilan',
        ]);
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $order->refresh();
        $this->assertSame($rider->id, $order->rider_id);
        $this->assertSame('assigned', $order->delivery_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.rider_auto_assigned', 'subject_id' => $order->id]);
    }

    public function test_marking_ready_with_multiple_available_riders_assigns_the_least_busy_one(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->once();

        [$product, $seller, $sellerUser] = $this->makeProduct();
        $seller->update(['municipality' => 'Cantilan']);

        $busyRider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Cantilan']);
        $freeRider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Cantilan']);

        // busyRider already has an in-progress delivery, so the free rider
        // should win even though both are "available" and in-municipality.
        $existingOrder = $this->makeDeliveryOrder($seller, $busyRider, 'out_for_delivery');

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09179999999']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $this->assertSame($freeRider->id, $order->fresh()->rider_id);
    }

    public function test_marking_ready_with_an_equally_busy_tie_assigns_the_lower_id_rider(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->once();

        [$product, $seller, $sellerUser] = $this->makeProduct();
        $seller->update(['municipality' => 'Cantilan']);

        $riderA = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Cantilan']);
        $riderB = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Cantilan']);
        $lowerId = min($riderA->id, $riderB->id);

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $this->assertSame($lowerId, $order->fresh()->rider_id);
    }

    public function test_marking_ready_does_not_auto_assign_when_no_riders_are_available(): void
    {
        [$product, $seller, $sellerUser] = $this->makeProduct();
        $seller->update(['municipality' => 'Cantilan']);
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $this->assertNull($order->fresh()->rider_id);
    }

    public function test_marking_ready_falls_back_to_system_wide_sole_rider_when_seller_has_no_municipality(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->once();

        [$product, $seller, $sellerUser] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available']);
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $this->assertSame($rider->id, $order->fresh()->rider_id);
    }

    public function test_marking_ready_prefers_seller_municipality_over_a_less_busy_rider_elsewhere(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->once();

        [$product, $seller, $sellerUser] = $this->makeProduct();
        $seller->update(['municipality' => 'Cantilan']);

        $localRider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Cantilan']);
        // Idle and available, but in a different municipality — should lose
        // to the busier-but-local rider, since municipality is filtered
        // first and only the local pool is considered.
        User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Madrid']);

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $this->assertSame($localRider->id, $order->fresh()->rider_id);
    }

    // ---- Rider advances the delivery ----

    public function test_a_rider_can_advance_an_assigned_order_stage_by_stage(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->times(3);

        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider, 'assigned');

        $component = Livewire::actingAs($rider)->test(RiderDashboard::class);

        $component->call('advance', $order->id);
        $this->assertSame('picked_up', $order->fresh()->delivery_status);

        $component->call('advance', $order->id);
        $this->assertSame('out_for_delivery', $order->fresh()->delivery_status);

        // The final stage requires proof/COD confirmation — advance() just
        // opens that modal rather than completing the order outright.
        $component->call('advance', $order->id);
        $this->assertSame('out_for_delivery', $order->fresh()->delivery_status);
        $component->assertSet('deliveringOrderId', $order->id);

        // The buyer's emailed handover code is required to finish.
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $order->fresh()->delivery_otp);
        $component->set('codCollectedInput', true)->call('deliverWithProof')->assertHasErrors('handoverCode');
        $component->set('handoverCode', $order->fresh()->delivery_otp)->call('deliverWithProof');
        $order->refresh();
        $this->assertSame('delivered', $order->delivery_status);
        $this->assertNull($order->delivery_otp); // used up
        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertTrue($order->cod_collected);
    }

    public function test_delivering_a_cod_order_requires_confirming_collection(): void
    {
        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider, 'out_for_delivery');

        Livewire::actingAs($rider)
            ->test(RiderDashboard::class)
            ->call('openDeliverModal', $order->id)
            ->set('codCollectedInput', false)
            ->call('deliverWithProof')
            ->assertHasErrors('codCollectedInput');

        $this->assertSame('out_for_delivery', $order->fresh()->delivery_status);
    }

    public function test_advancing_a_delivered_order_further_does_nothing(): void
    {
        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider, 'delivered');

        Livewire::actingAs($rider)
            ->test(RiderDashboard::class)
            ->call('advance', $order->id);

        $this->assertSame('delivered', $order->fresh()->delivery_status);
    }

    public function test_a_rider_cannot_advance_an_order_not_assigned_to_them(): void
    {
        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $otherRider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $otherRider, 'assigned');

        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('advance', $order->id);

        $this->assertSame('assigned', $order->fresh()->delivery_status);
    }

    public function test_the_delivered_tab_shows_which_products_were_in_the_order(): void
    {
        [$product, $seller] = $this->makeProduct();
        $product->update(['name_en' => 'Fresh Coconut Vinegar']);
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'completed', 'completed_at' => now(),
            'subtotal' => 100, 'total' => 100, 'fulfillment_method' => 'delivery',
            'delivery_address' => 'Test Address', 'rider_id' => $rider->id, 'delivery_status' => 'delivered',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);

        $response = Livewire::actingAs($rider)->test(RiderDashboard::class)->set('filter', 'delivered');

        $response->assertSee('Fresh Coconut Vinegar');
    }

    public function test_lifetime_stats_reflect_delivered_and_failed_counts_across_both_tabs(): void
    {
        [$product, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        $makeOrder = function (string $deliveryStatus) use ($product, $seller, $rider) {
            $order = Order::create([
                'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
                'status' => $deliveryStatus === 'delivered' ? 'completed' : 'ready',
                'subtotal' => 100, 'total' => 100, 'fulfillment_method' => 'delivery',
                'delivery_address' => 'Test Address', 'rider_id' => $rider->id, 'delivery_status' => $deliveryStatus,
            ]);
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
                'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
            ]);
            return $order;
        };

        $makeOrder('delivered');
        $makeOrder('delivered');
        $makeOrder('failed');
        $makeOrder('assigned'); // still active, doesn't count as attempted

        $component = Livewire::actingAs($rider)->test(RiderDashboard::class);

        $this->assertSame(2, $component->viewData('deliveredCount'));
        $this->assertSame(1, $component->viewData('failedCount'));
        $this->assertSame(67, $component->viewData('successRate'));
    }

    public function test_advancing_through_stages_stamps_each_timestamp(): void
    {
        $this->mock(UserNotifier::class)->shouldReceive('notify')->times(3);

        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider, 'assigned');
        $this->assertNull($order->picked_up_at);

        $component = Livewire::actingAs($rider)->test(RiderDashboard::class);

        $component->call('advance', $order->id);
        $this->assertNotNull($order->fresh()->picked_up_at);

        $component->call('advance', $order->id);
        $this->assertNotNull($order->fresh()->out_for_delivery_at);

        $component->call('advance', $order->id);
        $component->set('codCollectedInput', true)->set('handoverCode', $order->fresh()->delivery_otp)->call('deliverWithProof');
        $this->assertNotNull($order->fresh()->delivered_at);
    }

    public function test_assigning_a_rider_stamps_assigned_at_once_and_a_retry_does_not_reset_it(): void
    {
        [$product, $seller, $sellerUser] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);

        app(\App\Services\RiderAssignmentService::class)->assignRider($order, $rider);
        $firstAssignedAt = $order->fresh()->assigned_at;
        $this->assertNotNull($firstAssignedAt);

        // Fail then retry — assigned_at should be untouched, since the stat
        // it feeds (average delivery time) is meant to reflect the order's
        // whole lifetime, not just the latest attempt.
        Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->call('openFailModal', $order->id)
            ->set('failReason', 'Buyer not home')
            ->call('markFailed');
        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('retryDelivery', $order->id);

        $this->assertEquals($firstAssignedAt->timestamp, $order->fresh()->assigned_at->timestamp);
    }

    public function test_average_delivery_time_is_computed_from_assigned_to_delivered(): void
    {
        [$product, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'completed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
            'rider_id' => $rider->id, 'delivery_status' => 'delivered',
            'assigned_at' => now()->subMinutes(30), 'delivered_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);

        $component = Livewire::actingAs($rider)->test(RiderDashboard::class);

        $this->assertSame('30 min', $component->viewData('avgDeliveryTime'));
    }

    public function test_estimated_earnings_is_delivered_count_times_the_configured_rate(): void
    {
        config(['services.rider_delivery_fee' => 75]);
        [$product, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        foreach (range(1, 2) as $i) {
            $order = Order::create([
                'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
                'status' => 'completed', 'subtotal' => 100, 'total' => 100,
                'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
                'rider_id' => $rider->id, 'delivery_status' => 'delivered',
            ]);
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
                'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
            ]);
        }

        $component = Livewire::actingAs($rider)->test(RiderDashboard::class);

        $this->assertEquals(150.0, $component->viewData('estimatedEarnings'));
    }

    public function test_searching_delivery_history_by_order_number(): void
    {
        [$product, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        $match = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'completed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
            'rider_id' => $rider->id, 'delivery_status' => 'delivered',
        ]);
        OrderItem::create([
            'order_id' => $match->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);
        $other = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id,
            'status' => 'completed', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Test Address',
            'rider_id' => $rider->id, 'delivery_status' => 'delivered',
        ]);
        OrderItem::create([
            'order_id' => $other->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);

        $response = Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->set('filter', 'delivered')
            ->set('search', $match->order_number);

        $response->assertSee($match->order_number);
        $response->assertDontSee($other->order_number);
    }

    public function test_a_non_rider_user_cannot_reach_the_rider_dashboard(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'is_rider' => false]);

        $this->actingAs($buyer)->get(route('rider.dashboard'))->assertForbidden();
    }

    public function test_a_rider_can_reach_the_rider_dashboard(): void
    {
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        $this->actingAs($rider)->get(route('rider.dashboard'))->assertOk();
    }

    // ---- Buyer-facing tracker ----

    public function test_a_pickup_order_never_shows_the_delivery_tracker(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100,
        ]);

        $response = $this->actingAs($buyer)->get(route('buyer.order-detail', $order));

        $response->assertOk();
        $response->assertDontSee(__('delivery.tracking_title'));
    }

    public function test_a_delivery_order_shows_the_tracker_once_a_rider_is_assigned(): void
    {
        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider, 'out_for_delivery');

        $response = $this->actingAs($order->buyer)->get(route('buyer.order-detail', $order));

        $response->assertOk();
        $response->assertSee(__('delivery.tracking_title'));
        $response->assertSee(__('delivery.stage_out_for_delivery'));
    }

    // ---- Buyer-facing pickup code (shown in-app in addition to SMS) ----

    public function test_a_ready_pickup_order_shows_the_buyers_pickup_code(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'pickup',
            'delivery_otp' => '123456', 'delivery_otp_expires_at' => now()->addHours(24),
        ]);

        $response = $this->actingAs($buyer)->get(route('buyer.order-detail', $order));

        $response->assertOk();
        $response->assertSee(__('delivery.pickup_code_label'));
        $response->assertSee('123456');
    }

    public function test_an_expired_pickup_code_is_not_shown(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'pickup',
            'delivery_otp' => '123456', 'delivery_otp_expires_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($buyer)->get(route('buyer.order-detail', $order));

        $response->assertOk();
        $response->assertDontSee(__('delivery.pickup_code_label'));
    }

    public function test_a_delivery_order_never_shows_the_pickup_code(): void
    {
        [, $seller] = $this->makeProduct();
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->makeDeliveryOrder($seller, $rider, 'assigned');
        $order->update(['delivery_otp' => '123456', 'delivery_otp_expires_at' => now()->addHours(24)]);

        $response = $this->actingAs($order->buyer)->get(route('buyer.order-detail', $order));

        $response->assertOk();
        $response->assertDontSee(__('delivery.pickup_code_label'));
    }

    // ---- Admin toggles rider status ----

    public function test_admin_can_toggle_a_buyers_rider_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer', 'is_rider' => false]);

        Livewire::actingAs($admin)->test(AdminRiders::class)->call('toggleRider', $buyer->id);
        $this->assertTrue($buyer->fresh()->is_rider);

        Livewire::actingAs($admin)->test(AdminRiders::class)->call('toggleRider', $buyer->id);
        $this->assertFalse($buyer->fresh()->is_rider);
    }
}
