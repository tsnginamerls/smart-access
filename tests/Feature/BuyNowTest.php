<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Livewire\ProductDetail;
use App\Models\Barangay;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BuyNowTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 10, float $price = 150): Product
    {
        $barangay = Barangay::create(['name' => 'Test Barangay ' . uniqid(), 'municipality' => 'Test', 'province' => 'Surigao del Sur']);
        $sellerUser = User::factory()->create(['role' => 'seller', 'barangay_id' => $barangay->id]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'cat-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id, 'barangay_id' => $barangay->id,
            'name_en' => 'Buy Now Test Product', 'price' => $price, 'stock' => $stock, 'active' => true,
        ]);
    }

    public function test_buy_now_does_not_touch_the_saved_cart(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $existingProduct = $this->makeProduct();
        $buyNowProduct = $this->makeProduct(price: 150);

        // Buyer already has something in their real cart
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $existingProduct->id, 'qty' => 2]);

        Livewire::actingAs($buyer)->test(ProductDetail::class, ['product' => $buyNowProduct])
            ->set('qty', 3)
            ->call('buyNow')
            ->assertRedirect(route('buyer.cart'));

        // The saved cart must be completely unchanged — still just the original item
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['product_id' => $existingProduct->id, 'qty' => 2]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $buyNowProduct->id]);

        $this->assertEquals([
            'product_id' => $buyNowProduct->id,
            'variant_id' => null,
            'qty' => 3,
        ], session('buy_now'));
    }

    public function test_buyer_cart_reads_the_buy_now_session_and_skips_straight_to_checkout(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct(price: 150);
        session(['buy_now' => ['product_id' => $product->id, 'variant_id' => null, 'qty' => 2]]);

        $component = Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->assertSet('step', 'checkout')
            ->assertSet('buyNowMode', true);

        $html = $component->html();
        $this->assertStringContainsString('300.00', $html); // 150 * 2

        // The session flag must be consumed, not left lying around
        $this->assertNull(session('buy_now'));
    }

    public function test_buy_now_checkout_creates_order_without_ever_creating_a_cart_item(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct(stock: 10, price: 150);
        $point = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);
        session(['buy_now' => ['product_id' => $product->id, 'variant_id' => null, 'qty' => 2]]);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('pickupPointId', $point->id)
            ->set('paymentMethod', 'cod')
            ->call('checkout')
            ->assertSet('message', '');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('cart_items', 0); // never created, nothing to clean up
        $this->assertEquals(8, $product->fresh()->stock); // 10 - 2

        $order = Order::first();
        $this->assertEquals(300.0, (float) $order->total); // 150 * 2

        echo "\nPASS: Buy Now order {$order->order_number} created, total=₱{$order->total}, cart_items still 0\n";
    }
}
