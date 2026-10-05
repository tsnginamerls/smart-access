<?php

namespace Tests\Feature;

use App\Livewire\SellerTrends;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The seller Analytics page must be accurate: revenue only from completed
 * orders (the seller's own items, no delivery fee), counted on the day the
 * order was completed, orders counted once per checkout, and every period
 * compared with the one before it.
 */
class SellerAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $sellerUser;
    private Seller $seller;
    private Product $mango;
    private Product $honey;
    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-15 12:00'));

        $this->sellerUser = User::factory()->create(['role' => 'seller']);
        $this->seller = Seller::create(['user_id' => $this->sellerUser->id, 'business_name' => 'Mango Farm', 'lgu_verified' => true]);
        $category = Category::create(['name_en' => 'Fruits', 'slug' => 'fruits-' . uniqid(), 'active' => true]);
        $this->mango = Product::create(['seller_id' => $this->seller->id, 'category_id' => $category->id, 'name_en' => 'Mangoes', 'price' => 50, 'stock' => 100, 'active' => true]);
        $this->honey = Product::create(['seller_id' => $this->seller->id, 'category_id' => $category->id, 'name_en' => 'Honey', 'price' => 200, 'stock' => 100, 'active' => true]);
        $this->buyer = User::factory()->create(['role' => 'buyer']);
    }

    /** @param array<int, array{0: Product, 1: int}> $lines */
    private function order(string $status, array $lines, ?string $completedAt = null, string $placedAt = '2026-10-10 09:00', ?User $buyer = null, float $deliveryFee = 0, string $method = 'pickup'): Order
    {
        $this->travelTo(Carbon::parse($placedAt));
        $subtotal = collect($lines)->sum(fn ($l) => $l[0]->price * $l[1]);

        $order = Order::create([
            'buyer_id' => ($buyer ?? $this->buyer)->id, 'status' => $status, 'payment_method' => 'cod',
            'subtotal' => $subtotal, 'delivery_fee' => $deliveryFee, 'total' => $subtotal + $deliveryFee,
            'fulfillment_method' => $method,
            'completed_at' => $completedAt ? Carbon::parse($completedAt) : null,
        ]);
        foreach ($lines as [$product, $qty]) {
            $order->items()->create([
                'product_id' => $product->id, 'seller_id' => $this->seller->id, 'qty' => $qty,
                'unit_price' => $product->price, 'subtotal' => $product->price * $qty,
                'seller_status' => $status === 'completed' ? 'ready' : 'pending',
            ]);
        }

        $this->travelTo(Carbon::parse('2026-10-15 12:00'));

        return $order;
    }

    private function report(string $range = '30d'): array
    {
        return (new SellerAnalytics($this->seller, $range))->report();
    }

    public function test_revenue_counts_only_completed_orders_and_never_the_delivery_fee(): void
    {
        $this->order('completed', [[$this->mango, 2]], '2026-10-12 10:00', deliveryFee: 60, method: 'delivery'); // 100
        $this->order('ready', [[$this->honey, 1]]);      // not money yet
        $this->order('pending', [[$this->honey, 1]]);
        $this->order('cancelled', [[$this->honey, 5]]);

        $k = $this->report()['kpis'];

        $this->assertSame(100.0, $k['revenue']['value']);
        $this->assertSame(1, $k['orders']['value']);
        $this->assertSame(2, $k['units']['value']);
    }

    public function test_a_sale_counts_on_the_day_it_was_completed_not_the_day_it_was_placed(): void
    {
        // Placed 40 days ago (outside 30d), completed 3 days ago (inside).
        $this->order('completed', [[$this->honey, 1]], '2026-10-12 10:00', placedAt: '2026-09-05 10:00');

        $r = $this->report('30d');

        $this->assertSame(200.0, $r['kpis']['revenue']['value']);
        $bar = collect($r['chart'])->firstWhere('key', '2026-10-12');
        $this->assertSame(200.0, $bar['revenue']);
    }

    public function test_one_checkout_with_several_products_is_one_order(): void
    {
        $this->order('completed', [[$this->mango, 2], [$this->honey, 1]], '2026-10-14 10:00'); // 300

        $k = $this->report()['kpis'];

        $this->assertSame(1, $k['orders']['value']);
        $this->assertSame(300.0, $k['aov']['value']);
        $this->assertSame(1, $k['customers']['value']);
    }

    public function test_figures_are_compared_with_the_previous_period(): void
    {
        $this->order('completed', [[$this->mango, 2]], '2026-09-10 10:00'); // previous 30 days: 100
        $this->order('completed', [[$this->mango, 3]], '2026-10-10 10:00'); // this 30 days: 150

        $k = $this->report('30d')['kpis'];

        $this->assertSame(150.0, $k['revenue']['value']);
        $this->assertSame(50.0, $k['revenue']['change']);
    }

    public function test_no_previous_data_means_no_made_up_percentage(): void
    {
        $this->order('completed', [[$this->mango, 2]], '2026-10-10 10:00');

        $this->assertNull($this->report()['kpis']['revenue']['change']);
    }

    public function test_the_chart_has_a_bar_for_every_day_week_or_month_even_with_no_sales(): void
    {
        $this->order('completed', [[$this->mango, 2]], '2026-10-10 10:00');

        $this->assertCount(7, $this->report('7d')['chart']);
        $this->assertCount(30, $this->report('30d')['chart']);
        $this->assertCount(12, $this->report('12m')['chart']);
        $this->assertContains(count($this->report('90d')['chart']), [13, 14]);

        foreach (SellerAnalytics::RANGES as $range) {
            $r = $this->report($range);
            $this->assertEquals($r['kpis']['revenue']['value'], collect($r['chart'])->sum('revenue'), "chart total ≠ revenue for {$range}");
        }
    }

    public function test_completion_rate_ignores_open_orders(): void
    {
        foreach (range(1, 3) as $i) {
            $this->order('completed', [[$this->mango, 1]], '2026-10-12 10:00');
        }
        $this->order('cancelled', [[$this->mango, 1]], placedAt: '2026-10-12 10:00');
        $this->order('pending', [[$this->mango, 1]]); // still open: must not lower the rate

        $this->assertSame(75.0, (float) $this->report()['kpis']['completion']['value']);

        $growth = $this->seller->growthBreakdown();
        $this->assertSame(75, $growth['completion']['rate']);
        $this->assertSame(30, $growth['completion']['points']); // 75% of 40
    }

    public function test_returning_customers_are_buyers_with_two_or_more_completed_orders(): void
    {
        $other = User::factory()->create(['role' => 'buyer']);
        $this->order('completed', [[$this->mango, 1]], '2026-08-01 10:00');                 // earlier order, same buyer
        $this->order('completed', [[$this->mango, 1]], '2026-10-12 10:00');
        $this->order('completed', [[$this->mango, 1]], '2026-10-12 11:00', buyer: $other); // first-timer

        $k = $this->report()['kpis'];

        $this->assertSame(2, $k['customers']['value']);
        $this->assertSame(1, $k['customers']['returning']);
    }

    public function test_top_products_show_share_views_and_conversion(): void
    {
        $this->order('completed', [[$this->honey, 3]], '2026-10-12 10:00'); // 600
        $this->order('completed', [[$this->mango, 4]], '2026-10-13 10:00'); // 200
        foreach (range(1, 10) as $i) {
            ProductView::create(['product_id' => $this->honey->id, 'session_id' => "s{$i}", 'viewed_at' => now()->subDays(2)]);
        }

        $top = $this->report()['products'];

        $this->assertSame('Honey', $top[0]['name']);
        $this->assertSame(75, (int) $top[0]['share']);
        $this->assertSame(10, $top[0]['views']);
        $this->assertSame(10.0, $top[0]['conversion']); // 1 order / 10 views
        $this->assertNull($top[1]['conversion']);       // no views recorded → no made-up rate
    }

    public function test_products_viewed_but_not_bought_are_flagged(): void
    {
        foreach (range(1, 4) as $i) {
            ProductView::create(['product_id' => $this->mango->id, 'session_id' => "v{$i}", 'viewed_at' => now()->subDay()]);
        }

        $this->assertSame('Mangoes', $this->report()['notSelling'][0]['name']);
    }

    public function test_restock_forecast_uses_the_last_30_days_selling_pace(): void
    {
        $this->mango->update(['stock' => 4]);
        $this->order('pending', [[$this->mango, 30]], placedAt: '2026-10-01 10:00'); // 1 a day

        $row = collect($this->report()['restock'])->firstWhere('name', 'Mangoes');

        $this->assertSame(1.0, $row['perDay']);
        $this->assertSame(4, $row['daysLeft']);
    }

    public function test_only_approved_reviews_count(): void
    {
        $first = $this->order('completed', [[$this->mango, 1]], '2026-10-12 10:00');
        $second = $this->order('completed', [[$this->mango, 1]], '2026-10-13 10:00');
        Review::create(['product_id' => $this->mango->id, 'user_id' => $this->buyer->id, 'order_id' => $first->id, 'rating' => 5, 'approved' => true]);
        Review::create(['product_id' => $this->mango->id, 'user_id' => $this->buyer->id, 'order_id' => $second->id, 'rating' => 1, 'approved' => false]);

        $ratings = $this->report()['ratings'];

        $this->assertSame(5.0, $ratings['average']);
        $this->assertSame(1, $ratings['count']);
        $this->assertSame(5.0, $this->seller->averageRating());
    }

    public function test_the_page_renders_in_both_languages_and_switches_period(): void
    {
        $this->order('completed', [[$this->mango, 2]], '2026-10-12 10:00');

        foreach (['en' => 'Sales over time', 'bsy' => 'Baligya sa paglabay sa panahon'] as $locale => $heading) {
            $this->actingAs($this->sellerUser)->withSession(['locale' => $locale])
                ->get(route('seller.trends'))
                ->assertOk()
                ->assertSee($heading)
                ->assertSee('₱100.00');
        }

        Livewire::actingAs($this->sellerUser)->test(SellerTrends::class)
            ->call('setRange', '7d')->assertSet('range', '7d')
            ->call('setRange', 'bogus')->assertSet('range', '30d');
    }
}
