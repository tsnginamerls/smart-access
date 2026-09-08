<?php

namespace Tests\Feature;

use App\Models\Barangay;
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
        $barangay = Barangay::create(['name' => 'Test Barangay', 'municipality' => 'Test', 'province' => 'Test']);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'barangay_id' => $barangay->id,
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
            ->assertSee('No completed orders yet');
    }

    public function test_monthly_revenue_groups_correctly_and_keeps_only_the_most_recent_six_months(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $buyer = User::factory()->create(['role' => 'buyer']);

        // 8 distinct months of revenue — only the most recent 6 should survive.
        for ($i = 7; $i >= 0; $i--) {
            $this->completedOrder($buyer, $seller, $product, 100 + $i, now()->subMonths($i));
        }
        // Two orders in the same (most recent) month — should sum together.
        $this->completedOrder($buyer, $seller, $product, 50, now());

        $component = Livewire::actingAs($sellerUser)->test(\App\Livewire\SellerTrends::class);
        $component->assertOk();

        $monthlyRevenue = $component->viewData('monthlyRevenue');
        $this->assertCount(6, $monthlyRevenue, 'should keep only the most recent 6 months');

        $months = $monthlyRevenue->pluck('month')->values()->all();
        $sorted = $months;
        sort($sorted);
        $this->assertSame($sorted, $months, 'months should be in ascending order for the chart');

        $currentMonthKey = now()->format('Y-m');
        $currentMonthRow = $monthlyRevenue->firstWhere('month', $currentMonthKey);
        $this->assertNotNull($currentMonthRow);
        $this->assertEquals(150.0, (float) $currentMonthRow->revenue); // 100 + 50 from the two orders this month
    }
}
