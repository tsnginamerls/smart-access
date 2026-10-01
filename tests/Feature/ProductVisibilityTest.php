<?php

namespace Tests\Feature;

use App\Livewire\ProductGrid;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Products must be visible without depending on JavaScript: the grid is
 * rendered on the server and never uses the scroll-reveal animation, which
 * used to leave cards invisible after Livewire re-renders on some devices.
 */
class ProductVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name): Product
    {
        $seller = Seller::create([
            'user_id' => User::factory()->create(['role' => 'seller'])->id,
            'business_name' => 'Visible Seller',
        ]);
        $seller->forceFill(['lgu_verified' => true])->save();
        $category = Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true, 'icon' => '🍯']);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => $name, 'price' => 100, 'stock' => 10, 'active' => true,
            'thumbnail' => 'products/honey.jpg',
        ]);
    }

    public function test_the_grid_renders_product_names_on_the_server_without_the_reveal_animation(): void
    {
        $this->product('Wild Honey Jar');

        Livewire::test(ProductGrid::class)
            ->assertSee('Wild Honey Jar')
            ->assertDontSeeHtml('class="reveal ')
            ->assertSeeHtml('data-fallback="🍯"');
    }

    public function test_products_stay_visible_after_filtering_and_clearing(): void
    {
        $this->product('Wild Honey Jar');

        Livewire::test(ProductGrid::class)
            ->set('search', 'Honey')->assertSee('Wild Honey Jar')
            ->set('search', '')->assertSee('Wild Honey Jar')
            ->assertDontSeeHtml('class="reveal ');
    }
}
