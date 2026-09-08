<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\Barangay;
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
        $barangay = Barangay::create(['name' => 'Test Barangay', 'municipality' => 'Test', 'province' => 'Surigao del Sur']);
        $sellerUser = User::factory()->create(['role' => 'seller', 'barangay_id' => $barangay->id]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'barangay_id' => $barangay->id,
            'name_en' => 'Test Product',
            'price' => $price,
            'stock' => $stock,
            'active' => true,
        ]);
    }

    public function test_checkout_blocks_without_a_pickup_point(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);
        PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('pickupPointId', null)
            ->call('checkout')
            ->assertSet('message', 'Please select a pick-up point before placing your order.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_succeeds_with_pickup_point_and_reduces_stock(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct(stock: 10, price: 100);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 3]);
        $point = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('pickupPointId', $point->id)
            ->set('paymentMethod', 'cod')
            ->call('checkout')
            ->assertSet('message', '');

        $this->assertDatabaseCount('orders', 1);
        // The checked-out item stays in the cart so the buyer can reorder it easily.
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertEquals(7, $product->fresh()->stock);

        $order = \App\Models\Order::first();
        $this->assertDatabaseCount('order_items', 1);
        echo "\nPASS: order {$order->order_number} created, total=₱{$order->total}, pickup_point_id={$order->pickup_point_id}, cart item retained\n";
    }
}
