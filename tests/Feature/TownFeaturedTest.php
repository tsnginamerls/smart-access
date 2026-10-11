<?php

namespace Tests\Feature;

use App\Livewire\BuyerDashboard;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use App\Services\TownFeatured;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TownFeaturedTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::create(['name_en' => 'Delicacies', 'slug' => 'delicacies', 'active' => true]);
    }

    private function seller(string $town, bool $verified = true): Seller
    {
        return Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => "Stall {$town}", 'municipality' => $town, 'lgu_verified' => $verified]);
    }

    private function product(Seller $seller, string $name, array $extra = []): Product
    {
        return Product::create(array_merge(['seller_id' => $seller->id, 'category_id' => $this->category->id, 'name_en' => $name, 'price' => 50, 'stock' => 10, 'active' => true], $extra));
    }

    private function sell(Product $product, int $qty, string $status = 'completed'): void
    {
        $order = Order::create(['buyer_id' => User::factory()->create(['role' => 'buyer'])->id, 'status' => $status, 'subtotal' => 50, 'total' => 50]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $product->seller_id, 'qty' => $qty, 'unit_price' => 50, 'subtotal' => 50 * $qty]);
    }

    public function test_each_town_ranks_featured_then_sold_then_rating(): void
    {
        $s = $this->seller('Lanuza');
        $quiet = $this->product($s, 'Quiet');
        $bestSeller = $this->product($s, 'Best Seller');
        $picked = $this->product($s, 'Admin Pick', ['featured' => true]);
        $wellRated = $this->product($s, 'Well Rated');

        $this->sell($bestSeller, 5);
        $this->sell($quiet, 9, 'cancelled'); // cancelled sales never count
        Review::create(['product_id' => $wellRated->id, 'user_id' => User::factory()->create()->id, 'order_id' => Order::first()->id, 'rating' => 5, 'approved' => true]);

        $ranked = app(TownFeatured::class)->byTown()['Lanuza']->map(fn ($r) => $r['product']->name_en)->all();

        $this->assertSame(['Admin Pick', 'Best Seller', 'Well Rated', 'Quiet'], $ranked);
    }

    public function test_only_active_in_stock_products_of_verified_sellers_in_service_towns(): void
    {
        $this->product($this->seller('Carmen', verified: false), 'Unverified');
        $s = $this->seller('Carmen');
        $this->product($s, 'Sold Out', ['stock' => 0]);
        $this->product($s, 'Hidden', ['active' => false]);
        $this->product($this->seller('Manila'), 'Elsewhere');
        $this->product($s, 'Good');

        $featured = app(TownFeatured::class)->byTown();

        $this->assertSame(['Carmen'], array_keys($featured));
        $this->assertSame(['Good'], $featured['Carmen']->map(fn ($r) => $r['product']->name_en)->all());
    }

    public function test_the_dashboard_shows_a_row_per_town_before_recommendations(): void
    {
        $this->product($this->seller('Madrid'), 'Madrid Kakanin');
        $this->product($this->seller('Carmen'), 'Carmen Tablea');
        $buyer = User::factory()->create(['role' => 'buyer', 'municipality' => 'Carmen']);

        $html = Livewire::actingAs($buyer)->test(BuyerDashboard::class)
            ->assertSee(__('buyer.featured_by_town'))
            ->assertSee('Madrid Kakanin')->assertSee('Carmen Tablea')
            ->html();

        // One section per town in service-area order, each a swipeable row.
        $this->assertLessThan(strpos($html, 'aria-label="Carmen"'), strpos($html, 'aria-label="Madrid"'));
        $this->assertStringContainsString('overflow-x-auto snap-x', $html);
        $this->assertLessThan(strpos($html, __('buyer.recommended_for_you')), strpos($html, __('buyer.featured_by_town')));
    }
}
