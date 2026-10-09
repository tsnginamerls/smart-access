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

class SearchAndPagerTest extends TestCase
{
    use RefreshDatabase;

    private Seller $seller;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        $this->seller = Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Bayogo Crafts', 'lgu_verified' => true]);
    }

    private function product(string $name, string $categorySlug = 'bamboo', array $extra = []): Product
    {
        $category = Category::firstOrCreate(['slug' => $categorySlug], ['name_en' => ucfirst($categorySlug) . ' Crafts', 'name_bisaya' => $categorySlug === 'bamboo' ? 'Kawayan' : null, 'active' => true]);

        return Product::create(array_merge(['seller_id' => $this->seller->id, 'category_id' => $category->id, 'name_en' => $name, 'price' => 100, 'stock' => 5, 'active' => true], $extra));
    }

    public function test_every_word_must_match_in_any_order_and_any_field(): void
    {
        $this->product('Bamboo Serving Tray');
        $this->product('Bamboo Cup Set');
        $this->product('Woven Tray', 'woven');
        $this->product('Suman', 'delicacies', ['description_bisaya' => 'Pilit nga giputos sa dahon sa lubi']);

        $names = fn (string $q) => Product::search($q)->pluck('name_en')->sort()->values()->all();

        $this->assertSame(['Bamboo Serving Tray'], $names('tray bamboo'));
        $this->assertSame(['Bamboo Cup Set', 'Bamboo Serving Tray'], $names('  BAMBOO  '));
        $this->assertSame(['Suman'], $names('dahon lubi'), 'Bisaya description');
        $this->assertSame(['Bamboo Cup Set', 'Bamboo Serving Tray'], $names('kawayan'), 'category name');
        $this->assertSame([], $names('grilled'));
    }

    public function test_no_match_names_the_search_term(): void
    {
        $this->product('Bamboo Serving Tray');

        Livewire::test(ProductGrid::class)
            ->set('search', 'Grilled')
            ->assertSee(__('product_grid.no_match_for', ['term' => 'Grilled']));
    }

    public function test_the_pager_is_just_previous_next_with_page_x_of_y(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->product("Item {$i}");
        }

        $html = Livewire::test(ProductGrid::class)->html();

        $this->assertStringContainsString(__('pagination.page_of', ['page' => 1, 'last' => 3]), $html);
        $this->assertStringContainsString('1–12 of 30', $html);
        $this->assertStringNotContainsString('gotoPage(', $html, 'no numbered page buttons');
        $this->assertStringContainsString("nextPage('page')", $html);
    }
}
