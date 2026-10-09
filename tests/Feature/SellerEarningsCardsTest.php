<?php

namespace Tests\Feature;

use App\Livewire\SellerDashboard;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** The dashboard earnings cards follow the Analytics rules: completed orders, dated by completion, no delivery fee. */
class SellerEarningsCardsTest extends TestCase
{
    use RefreshDatabase;

    private Seller $seller;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-08 15:00')); // a Thursday
        $this->seller = Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall', 'lgu_verified' => true]);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food', 'active' => true]);
        $this->product = Product::create(['seller_id' => $this->seller->id, 'category_id' => $category->id, 'name_en' => 'Suman', 'price' => 100, 'stock' => 50, 'active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function order(string $status, ?string $completedAt, float $subtotal, string $placedAt = '2026-10-01 09:00', float $deliveryFee = 0, int $lines = 1): void
    {
        $order = Order::create(['buyer_id' => User::factory()->create(['role' => 'buyer'])->id, 'status' => $status,
            'subtotal' => $subtotal, 'delivery_fee' => $deliveryFee, 'total' => $subtotal + $deliveryFee,
            'completed_at' => $completedAt ? Carbon::parse($completedAt) : null]);
        for ($i = 0; $i < $lines; $i++) {
            $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $this->product->id, 'seller_id' => $this->seller->id,
                'qty' => 1, 'unit_price' => $subtotal / $lines, 'subtotal' => $subtotal / $lines]);
            $item->forceFill(['created_at' => Carbon::parse($placedAt)])->save();
        }
    }

    public function test_sales_count_on_the_day_they_were_completed(): void
    {
        $this->order('completed', '2026-10-08 10:00', 200, placedAt: '2026-09-20 09:00', deliveryFee: 60, lines: 2); // placed last month, completed today
        $this->order('completed', '2026-10-06 10:00', 150);   // Monday this week
        $this->order('completed', '2026-10-02 10:00', 100);   // earlier this month
        $this->order('completed', '2026-09-15 10:00', 80);    // last month
        $this->order('ready', null, 999);                     // not money yet
        $this->order('cancelled', null, 500);

        $e = (new SellerAnalytics($this->seller))->earningsSummary();

        $this->assertSame([200.0, 1], [$e['today']['amount'], $e['today']['orders']], 'two lines of one checkout = one order; no delivery fee');
        $this->assertSame([350.0, 2], [$e['week']['amount'], $e['week']['orders']]);
        $this->assertSame([450.0, 3], [$e['month']['amount'], $e['month']['orders']]);
        $this->assertSame([530.0, 4], [$e['all']['amount'], $e['all']['orders']]);
        $this->assertSame('2026-10-05', $e['week']['from']->toDateString(), 'week starts Monday');
    }

    public function test_the_dashboard_shows_the_figures_with_order_counts_and_dates(): void
    {
        $this->order('completed', '2026-10-08 10:00', 1145);

        Livewire::actingAs($this->seller->user)->test(SellerDashboard::class)
            ->assertSee(__('seller.earnings_heading'))
            ->assertSee('₱1,145.00')
            ->assertSee('1 order · Oct 8', false)
            ->assertSee('Oct 5 – Oct 8')
            ->assertSee('October 2026')
            ->assertSee(__('seller.earnings_note'));
    }
}
