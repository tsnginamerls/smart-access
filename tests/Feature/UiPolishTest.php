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

class UiPolishTest extends TestCase
{
    use RefreshDatabase;

    private Seller $seller;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seller = Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall', 'lgu_verified' => true]);
        $this->category = Category::create(['name_en' => 'Delicacies', 'name_bisaya' => 'Kalan-on', 'slug' => 'delicacies', 'active' => true]);
    }

    private function products(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            Product::create(['seller_id' => $this->seller->id, 'category_id' => $this->category->id, 'name_en' => "Rice Cake {$i}", 'name_bisaya' => "Bibingka {$i}", 'price' => 50, 'stock' => 5, 'active' => true]);
        }
    }

    public function test_category_and_product_names_follow_the_chosen_language(): void
    {
        $this->products(1);

        app()->setLocale('en');
        Livewire::test(ProductGrid::class)
            ->assertSee('Delicacies')->assertDontSee('Kalan-on')
            ->assertSee('Rice Cake 1')->assertSee('"Bibingka 1"', false);

        app()->setLocale('bsy');
        Livewire::test(ProductGrid::class)
            ->assertSee('Kalan-on')
            ->assertSee('Bibingka 1')->assertSee('"Rice Cake 1"', false);
    }

    public function test_a_blank_translation_falls_back_to_english(): void
    {
        $product = Product::create(['seller_id' => $this->seller->id, 'category_id' => $this->category->id, 'name_en' => 'Banig', 'name_bisaya' => '', 'price' => 50, 'stock' => 5, 'active' => true]);

        app()->setLocale('bsy');
        $this->assertSame('Banig', $product->localized_name);
        $this->assertNull($product->alternate_name);
    }

    public function test_pagination_uses_the_site_style_with_a_summary(): void
    {
        $this->products(14);
        app()->setLocale('en');

        $html = Livewire::test(ProductGrid::class)->html();

        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('1–12 of 14', $html);
        $this->assertStringNotContainsString('dark:bg-gray-800', $html);
    }

    public function test_buyers_get_no_footer_on_phones_but_guests_do(): void
    {
        $this->assertStringNotContainsString('hidden lg:block">', $this->get(route('home'))->getContent());

        $html = $this->actingAs(User::factory()->create(['role' => 'buyer']))->get(route('home'))->getContent();
        $this->assertMatchesRegularExpression('/<footer class="[^"]*hidden lg:block/', $html);
    }

    public function test_the_public_seller_page_has_no_growth_breakdown(): void
    {
        $this->get(route('sellers.profile', $this->seller))
            ->assertOk()
            ->assertDontSee(__('seller.growth_score_breakdown'))
            ->assertDontSee(__('seller.your_score'));
    }

    public function test_the_map_offers_pin_the_centre(): void
    {
        $this->get(route('register'))->assertOk()->assertSee(__('location.pin_center'));
    }
}
