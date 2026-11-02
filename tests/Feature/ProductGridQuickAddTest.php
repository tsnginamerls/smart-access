<?php

namespace Tests\Feature;

use App\Livewire\ProductGrid;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Quick "add to cart" straight from a product card in the catalog grid
 * (no need to open the product page first) — only offered for products
 * with no variants, since a variant must be picked on the product page.
 */
class ProductGridQuickAddTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): Seller
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        return Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
    }

    private function makeCategory(): Category
    {
        return Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
    }

    public function test_a_buyer_can_quick_add_a_simple_product_from_the_grid(): void
    {
        $seller = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Honey',
            'price' => 150,
            'stock' => 10,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductGrid::class)
            ->call('quickAdd', $product->id);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'qty' => 1,
        ]);
    }

    public function test_quick_add_respects_the_products_minimum_order(): void
    {
        $seller = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Sacks of Rice',
            'price' => 500,
            'stock' => 50,
            'min_order' => 5,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductGrid::class)
            ->call('quickAdd', $product->id);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'qty' => 5,
        ]);
    }

    public function test_quick_add_increments_an_existing_cart_line_instead_of_duplicating(): void
    {
        $seller = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Honey',
            'price' => 150,
            'stock' => 10,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 2]);

        Livewire::actingAs($buyer)
            ->test(ProductGrid::class)
            ->call('quickAdd', $product->id);

        $this->assertSame(1, CartItem::where('user_id', $buyer->id)->where('product_id', $product->id)->count());
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'qty' => 3,
        ]);
    }

    public function test_quick_add_refuses_an_out_of_stock_product(): void
    {
        $seller = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Sold Out Item',
            'price' => 100,
            'stock' => 0,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductGrid::class)
            ->call('quickAdd', $product->id);

        $this->assertDatabaseMissing('cart_items', ['user_id' => $buyer->id, 'product_id' => $product->id]);
    }

    public function test_quick_add_on_a_variant_product_redirects_to_the_product_page_instead(): void
    {
        $seller = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Rice',
            'price' => 0,
            'stock' => 0,
            'active' => true,
        ]);
        ProductVariant::create(['product_id' => $product->id, 'label' => '5kg', 'price' => 250, 'stock' => 10, 'active' => true]);

        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductGrid::class)
            ->call('quickAdd', $product->id)
            ->assertRedirect(route('products.show', $product));

        $this->assertDatabaseMissing('cart_items', ['user_id' => $buyer->id, 'product_id' => $product->id]);
    }

    public function test_a_guest_is_redirected_to_login_on_quick_add(): void
    {
        $seller = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Honey',
            'price' => 150,
            'stock' => 10,
            'active' => true,
        ]);

        Livewire::test(ProductGrid::class)
            ->call('quickAdd', $product->id)
            ->assertRedirect(route('login'));
    }
}
