<?php

namespace Tests\Feature;

use App\Livewire\SellerDashboard;
use App\Livewire\SellerOrders;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerOrderFulfillmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A seller confirms a new order first; "Mark Ready" only appears (and only works) after that. */
class SellerConfirmFirstTest extends TestCase
{
    use RefreshDatabase;

    private User $sellerUser;
    private Seller $seller;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sellerUser = User::factory()->create(['role' => 'seller']);
        $this->seller = Seller::create(['user_id' => $this->sellerUser->id, 'business_name' => 'Stall', 'lgu_verified' => true]);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food', 'active' => true]);
        $product = Product::create(['seller_id' => $this->seller->id, 'category_id' => $category->id, 'name_en' => 'Bibingka', 'price' => 65, 'stock' => 5, 'active' => true]);
        $this->order = Order::create(['buyer_id' => User::factory()->create(['role' => 'buyer'])->id, 'status' => 'pending', 'subtotal' => 65, 'total' => 65]);
        OrderItem::create(['order_id' => $this->order->id, 'product_id' => $product->id, 'seller_id' => $this->seller->id, 'qty' => 1, 'unit_price' => 65, 'subtotal' => 65]);
    }

    public function test_a_pending_order_shows_confirm_only(): void
    {
        Livewire::actingAs($this->sellerUser)->test(SellerOrders::class)
            ->assertSee(__('seller.confirm_button'))
            ->assertDontSee(__('seller.mark_ready'));

        Livewire::actingAs($this->sellerUser)->test(SellerDashboard::class)
            ->assertSee(__('seller.confirm_button'))
            ->assertDontSee(__('seller.mark_ready'));
    }

    public function test_mark_ready_is_refused_until_the_order_is_confirmed(): void
    {
        $service = app(SellerOrderFulfillmentService::class);

        $result = $service->markOrderReady($this->order->id, $this->seller);
        $this->assertFalse($result['ok']);
        $this->assertSame(__('seller.confirm_first_toast'), $result['message']);
        $this->assertSame('pending', OrderItem::sole()->seller_status);

        $service->confirmOrder($this->order->id, $this->seller);
        $this->assertTrue($service->markOrderReady($this->order->id, $this->seller)['ok']);
        $this->assertSame('ready', $this->order->fresh()->status);
    }

    public function test_after_confirming_the_mark_ready_button_appears(): void
    {
        Livewire::actingAs($this->sellerUser)->test(SellerOrders::class)
            ->set('filter', 'confirmed')
            ->call('confirmOrder', $this->order->id)
            ->assertSee(__('seller.mark_ready'));
    }
}
