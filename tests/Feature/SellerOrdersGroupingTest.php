<?php

namespace Tests\Feature;

use App\Livewire\SellerOrders;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Multiple products bought from the same seller in one checkout already
 * share one order_id (BuyerCart::checkout() — "one order per seller"). This
 * covers grouping those into a single row/action on the Seller Orders page,
 * instead of one row per product line.
 */
class SellerOrdersGroupingTest extends TestCase
{
    use RefreshDatabase;

    private function makeSellerAndProducts(): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        $productA = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Pickled Papaya', 'price' => 50, 'stock' => 10, 'active' => true,
        ]);
        $productB = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Coconut Vinegar', 'price' => 105, 'stock' => 10, 'active' => true,
        ]);

        return [$sellerUser, $seller, $productA, $productB];
    }

    public function test_two_products_bought_in_one_checkout_render_as_a_single_grouped_row(): void
    {
        [$sellerUser, $seller, $productA, $productB] = $this->makeSellerAndProducts();
        $buyer = User::factory()->create(['role' => 'buyer']);

        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 205, 'total' => 205,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 105, 'subtotal' => 105, 'seller_status' => 'pending',
        ]);

        $component = Livewire::actingAs($sellerUser)->test(SellerOrders::class);

        $component->assertViewHas('groups', function ($groups) use ($order) {
            return $groups->count() === 1 && $groups->first()->order_id === $order->id
                && $groups->first()->items->count() === 2
                && (float) $groups->first()->subtotal === 205.0;
        });
        $component->assertSee('Pickled Papaya')->assertSee('Coconut Vinegar')->assertSee('205.00');
    }

    public function test_confirming_a_group_confirms_every_line_in_it_at_once(): void
    {
        [$sellerUser, $seller, $productA, $productB] = $this->makeSellerAndProducts();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 205, 'total' => 205]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 105, 'subtotal' => 105, 'seller_status' => 'pending',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('confirmOrder', $order->id);

        $this->assertSame(
            ['confirmed', 'confirmed'],
            OrderItem::where('order_id', $order->id)->pluck('seller_status')->all()
        );
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_marking_a_group_ready_marks_every_line_ready_and_sends_one_otp(): void
    {
        $this->mock(SmsService::class)->shouldReceive('sendLater')->once()->andReturn(true);

        [$sellerUser, $seller, $productA, $productB] = $this->makeSellerAndProducts();
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 205, 'total' => 205]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 105, 'subtotal' => 105, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);

        $this->assertSame(
            ['ready', 'ready'],
            OrderItem::where('order_id', $order->id)->pluck('seller_status')->all()
        );
        $order->refresh();
        $this->assertSame('ready', $order->status);
        $this->assertNotNull($order->delivery_otp);
    }

    public function test_orders_from_separate_checkouts_stay_as_separate_groups(): void
    {
        [$sellerUser, $seller, $productA, $productB] = $this->makeSellerAndProducts();
        $buyer = User::factory()->create(['role' => 'buyer']);

        $orderOne = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create([
            'order_id' => $orderOne->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 50, 'subtotal' => 50, 'seller_status' => 'pending',
        ]);

        $orderTwo = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 105, 'total' => 105]);
        OrderItem::create([
            'order_id' => $orderTwo->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 105, 'subtotal' => 105, 'seller_status' => 'pending',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)
            ->assertViewHas('groups', fn ($groups) => $groups->count() === 2);
    }

    public function test_a_legacy_group_with_mixed_item_statuses_still_displays_without_crashing(): void
    {
        [$sellerUser, $seller, $productA, $productB] = $this->makeSellerAndProducts();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 205, 'total' => 205]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 105, 'subtotal' => 105, 'seller_status' => 'confirmed',
        ]);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)
            ->set('filter', 'all')
            ->assertOk()
            ->assertViewHas('groups', fn ($groups) => $groups->count() === 1 && $groups->first()->seller_status === 'confirmed');
    }

    public function test_the_message_button_links_once_per_group_not_once_per_product(): void
    {
        // The page renders both a desktop table and a mobile-card layout for
        // the same data (one hidden via CSS depending on viewport), so a
        // correctly grouped single order legitimately appears twice in the
        // raw HTML — once per layout. It would be four times if the Message
        // link were still rendered per product line instead of per group.
        [$sellerUser, $seller, $productA, $productB] = $this->makeSellerAndProducts();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 205, 'total' => 205]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 105, 'subtotal' => 105, 'seller_status' => 'pending',
        ]);

        $html = Livewire::actingAs($sellerUser)->test(SellerOrders::class)->html();

        $this->assertSame(2, substr_count($html, route('messages.start', $buyer->id)));
    }
}
