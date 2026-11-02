<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Livewire\ProductDetail;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression test: nothing capped the quantity a buyer could add to cart, buy
 * now, or set via the cart's own stepper against the product's actual stock
 * — incrementQty() just did $qty++ forever, addToCart()/buyNow() only
 * checked the minimum order, and BuyerCart::updateQty() only floored at the
 * minimum too. A buyer could set an arbitrary quantity and only find out it
 * didn't fit once they hit "Place Order" at checkout, where
 * BuyerCart::checkout()'s stock lock finally rejects it.
 */
class CartStockCeilingTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 3): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Salted Egg', 'price' => 30, 'stock' => $stock, 'active' => true,
        ]);
    }

    public function test_the_quantity_stepper_cannot_go_past_available_stock(): void
    {
        $product = $this->makeProduct(3);
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductDetail::class, ['product' => $product])
            ->call('incrementQty')
            ->call('incrementQty')
            ->call('incrementQty')
            ->call('incrementQty') // 5th call — should be clamped at 3
            ->assertSet('qty', 3);
    }

    public function test_add_to_cart_rejects_a_quantity_above_stock(): void
    {
        $product = $this->makeProduct(3);
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductDetail::class, ['product' => $product])
            ->set('qty', 3)
            ->call('incrementQty') // clamps back to 3, stock is still 3
            ->call('addToCart');

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'qty' => 3]);
    }

    public function test_add_to_cart_accounts_for_what_is_already_in_the_cart(): void
    {
        $product = $this->makeProduct(3);
        $buyer = User::factory()->create(['role' => 'buyer']);

        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 2]);

        Livewire::actingAs($buyer)
            ->test(ProductDetail::class, ['product' => $product])
            ->set('qty', 2) // 2 already in cart + 2 more = 4, only 3 in stock
            ->call('addToCart');

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'qty' => 2]);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_buy_now_rejects_a_quantity_above_stock(): void
    {
        $product = $this->makeProduct(2);
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductDetail::class, ['product' => $product])
            ->set('qty', 5)
            ->call('buyNow');

        $this->assertNull(session('buy_now'));
    }

    public function test_the_cart_pages_own_quantity_stepper_cannot_exceed_stock(): void
    {
        $product = $this->makeProduct(3);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $item = CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->call('updateQty', $item->id, 99);

        $this->assertSame(3, $item->fresh()->qty);
    }
}
