<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 10, float $price = 100): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Test Product',
            'price' => $price,
            'stock' => $stock,
            'active' => true,
        ]);
    }

    public function test_pickup_checkout_needs_no_pickup_point_and_is_collected_at_the_seller(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);
        // An old shared pickup point existing must not be required or used.
        PickupPoint::create(['name' => 'Municipal Hall', 'address' => 'Somewhere', 'active' => true]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('paymentMethod', 'cod')
            ->call('checkout')
            ->assertSet('message', '');

        $order = \App\Models\Order::firstOrFail();
        $this->assertSame('pickup', $order->fulfillment_method);
        $this->assertNull($order->pickup_point_id);
    }

    public function test_checkout_succeeds_and_reduces_stock(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct(stock: 10, price: 100);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 3]);
        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('paymentMethod', 'cod')
            ->call('checkout')
            ->assertSet('message', '');

        $this->assertDatabaseCount('orders', 1);
        // The purchased item is removed from the cart.
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertEquals(7, $product->fresh()->stock);
        $this->assertDatabaseCount('order_items', 1);
    }
}
