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
 * The nav bar's mini-cart — icon + count badge with a hover-triggered,
 * view-only preview of what's in the cart. No remove/checkout actions live
 * here on purpose; clicking the icon itself links straight to the real
 * cart page for that.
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

    public function test_the_badge_only_shows_the_authenticated_buyers_own_items(): void
    {
        $product = $this->makeProduct();
        $owner = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        CartItem::create(['user_id' => $owner->id, 'product_id' => $product->id, 'qty' => 2]);

        Livewire::actingAs($otherBuyer)
            ->test(CartBadge::class)
            ->assertViewHas('count', 0)
            ->assertViewHas('items', fn ($items) => $items->isEmpty());
    }
}
