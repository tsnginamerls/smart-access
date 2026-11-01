<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * seller/trends 500'd in production: its monthly-revenue query used
 * substr(created_at, 1, 7) to bucket rows by month, which works on SQLite
 * (dates stored as text) but PostgreSQL doesn't implicitly cast a timestamp
 * column to text for substr(), so the query threw. Grouping is now done in
 * PHP after fetching, which is database-agnostic — these tests can't
 * reproduce the Postgres-specific failure on SQLite, but they lock in that
 * the replacement grouping logic itself is correct.
 */
class SellerTrendsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'lgu_verified' => true, 'capacity_status' => 'available']);

        return [$sellerUser, $seller];
    }

    private function makeProduct(Seller $seller): Product
    {
        $category = Category::create(['name_en' => 'Test', 'name_fil' => 'Test', 'name_bisaya' => 'Test', 'slug' => 'test-' . uniqid()]);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Test Product', 'name_fil' => 'Test', 'name_bisaya' => 'Test',
            'description_en' => 'x', 'price' => 100, 'stock' => 10, 'active' => true, 'unit' => 'piece',
        ]);
    }

    private function completedOrder(User $buyer, Seller $seller, Product $product, float $subtotal, \DateTimeInterface $when): void
    {
        // created_at/updated_at aren't fillable, and Eloquent stamps them to
        // now() on create() regardless — set them via forceFill so each
        // order actually lands in the intended month.
        $order = new Order();
        $order->forceFill([
            'buyer_id' => $buyer->id, 'status' => 'completed', 'payment_method' => 'cod',
            'payment_status' => 'paid', 'subtotal' => $subtotal, 'total' => $subtotal,
            'completed_at' => $when, 'created_at' => $when, 'updated_at' => $when,
        ])->save();

        $item = new OrderItem();
        $item->forceFill([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => $subtotal, 'subtotal' => $subtotal, 'seller_status' => 'ready',
            'created_at' => $when, 'updated_at' => $when,
        ])->save();
    }

    public function test_trends_page_renders_for_a_brand_new_seller_with_no_data(): void
    {
        [$sellerUser] = $this->makeSeller();

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerTrends::class)
            ->assertOk()
            ->assertSee(__('seller.an_no_sales_period'));
    }

    public function test_the_12_month_chart_groups_by_month_in_order_and_drops_older_months(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $buyer = User::factory()->create(['role' => 'buyer']);

        // 14 months of revenue — only the most recent 12 belong on the chart.
        for ($i = 13; $i >= 0; $i--) {
            // The first moment of each month: never in the future, whatever today's date is
            // (day 3 of the current month is still ahead on the 1st and 2nd).
            $this->completedOrder($buyer, $seller, $product, 100 + $i, now()->startOfMonth()->subMonths($i));
        }
        // A second order in the current month — must sum with the first.
        $this->completedOrder($buyer, $seller, $product, 50, now());

        $component = Livewire::actingAs($sellerUser)->test(\App\Livewire\SellerTrends::class)->call('setRange', '12m');
        $component->assertOk();

        $chart = collect($component->viewData('r')['chart']);
        $this->assertCount(12, $chart, 'one bar per month for the last 12 months');

        $keys = $chart->pluck('key')->all();
        $sorted = $keys;
        sort($sorted);
        $this->assertSame($sorted, $keys, 'months should be in ascending order for the chart');
        // startOfMonth() first: on the 31st, now()->subMonths(11) can overflow into the next month.
        $this->assertSame(now()->startOfMonth()->subMonths(11)->format('Y-m'), $keys[0]);

        $this->assertEquals(150.0, $chart->firstWhere('key', now()->format('Y-m'))['revenue']); // 100 + 50
    }
}
