<?php

namespace Tests\Feature;

use App\Livewire\CartBadge;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The nav bar's mini-cart dropdown — icon + count badge that opens into a
 * preview of what's actually in the cart, with an inline remove action.
 */
class CartBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(float $price = 150, int $stock = 10): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Honey',
            'price' => $price,
            'stock' => $stock,
            'active' => true,
        ]);
    }

    public function test_the_badge_shows_zero_for_a_guest(): void
    {
        Livewire::test(CartBadge::class)
            ->assertViewHas('count', 0)
            ->assertViewHas('items', fn ($items) => $items->isEmpty());
    }

    public function test_the_badge_totals_a_buyers_cart_correctly(): void
    {
        $product = $this->makeProduct(price: 150);
        $buyer = User::factory()->create(['role' => 'buyer']);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 3]);

        Livewire::actingAs($buyer)
            ->test(CartBadge::class)
            ->assertViewHas('count', 3)
            ->assertViewHas('total', 450.0);
    }

    public function test_a_buyer_can_remove_an_item_from_the_dropdown(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $item = CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(CartBadge::class)
            ->call('removeItem', $item->id)
            ->assertViewHas('count', 0);

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_a_buyer_cannot_remove_another_buyers_item(): void
    {
        $product = $this->makeProduct();
        $owner = User::factory()->create(['role' => 'buyer']);
        $intruder = User::factory()->create(['role' => 'buyer']);
        $item = CartItem::create(['user_id' => $owner->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($intruder)
            ->test(CartBadge::class)
            ->call('removeItem', $item->id);

        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
    }
}
