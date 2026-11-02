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
 * Storefront search by stall name and the "by town" (seller municipality)
 * filter — Product::scopeSearch() / scopeInMunicipality(), used by both the
 * ProductGrid component (catalog + homepage Featured) and the JSON API.
 */
class StorefrontDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, string $stall, ?string $municipality, array $overrides = []): Product
    {
        $seller = Seller::create(['lgu_verified' => true, 
            'user_id'       => User::factory()->create(['role' => 'seller'])->id,
            'business_name' => $stall,
            'municipality'  => $municipality,
        ]);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true]);

        return Product::create(array_merge([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'name_en'     => $name,
            'price'       => 50,
            'stock'       => 10,
            'active'      => true,
        ], $overrides));
    }

    public function test_searching_a_stall_name_finds_its_products(): void
    {
        $this->product('Suman', "Aling Nena's Kakanin", 'Cantilan');
        $this->product('Honey', 'Forest Bees', 'Madrid');

        Livewire::test(ProductGrid::class)
            ->set('search', 'aling nena')
            ->assertSee('Suman')
            ->assertDontSee('Honey');
    }

    public function test_search_is_case_insensitive_for_product_names(): void
    {
        $this->product('Coconut Vinegar', 'Stall A', 'Carmen');

        $this->assertSame(1, Product::search('COCONUT vinegar')->count());
        $this->assertSame(1, Product::search('  vinegar ')->count());
        $this->assertSame(0, Product::search('mango')->count());
    }

    public function test_an_empty_search_returns_everything(): void
    {
        $this->product('A', 'S1', 'Carmen');
        $this->product('B', 'S2', 'Lanuza');

        $this->assertSame(2, Product::search('')->count());
        $this->assertSame(2, Product::search(null)->count());
    }

    public function test_the_town_filter_shows_only_that_municipalitys_sellers(): void
    {
        $this->product('Cantilan Suman', 'Stall C', 'Cantilan');
        $this->product('Lanuza Honey', 'Stall L', 'Lanuza');

        Livewire::test(ProductGrid::class)
            ->set('municipality', 'Cantilan')
            ->assertSee('Cantilan Suman')
            ->assertDontSee('Lanuza Honey');
    }

    public function test_featured_products_can_be_filtered_by_town(): void
    {
        $this->product('Featured Cantilan', 'Stall C', 'Cantilan', ['featured' => true]);
        $this->product('Featured Lanuza', 'Stall L', 'Lanuza', ['featured' => true]);
        $this->product('Plain Cantilan', 'Stall C2', 'Cantilan');

        Livewire::test(ProductGrid::class, ['featured' => true])
            ->set('municipality', 'Cantilan')
            ->assertSee('Featured Cantilan')
            ->assertDontSee('Featured Lanuza')
            ->assertDontSee('Plain Cantilan');
    }

    public function test_an_unknown_town_is_ignored_rather_than_hiding_everything(): void
    {
        $this->product('Any Product', 'Stall', 'Carmen');

        Livewire::test(ProductGrid::class)
            ->set('municipality', 'Atlantis')
            ->assertSee('Any Product');
    }

    public function test_clear_filters_resets_the_town(): void
    {
        Livewire::test(ProductGrid::class)
            ->set('municipality', 'Madrid')
            ->call('clearFilters')
            ->assertSet('municipality', '');
    }

    public function test_the_api_search_also_matches_stall_names_and_towns(): void
    {
        $match = $this->product('Pickled Papaya', 'Carmen Pickles', 'Carmen');
        $this->product('Honey', 'Forest Bees', 'Madrid');

        $ids = collect($this->getJson('/api/products?search=carmen+pickles')->json('data'))->pluck('id');
        $this->assertSame([$match->id], $ids->all());

        $ids = collect($this->getJson('/api/products?municipality=Madrid')->json('data'))->pluck('name_en');
        $this->assertSame(['Honey'], $ids->all());
    }
}
