<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Data-driven "Trending" products (panel feedback item 9). Ranked by a
 * weighted score (views + orders*5) over a rolling window, cached for 15
 * minutes — see Product::trending(). Additive to the admin-toggled
 * `featured` flag, not a replacement for it.
 */
class TrendingProductsTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(string $name): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => $name,
            'price' => 100,
            'stock' => 10,
            'active' => true,
        ]);
    }

    private function makeOrderItem(Product $product): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $pickup = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);
        $order = Order::create([
            'order_number' => 'TEST-' . uniqid(),
            'buyer_id' => $buyer->id,
            'pickup_point_id' => $pickup->id,
            'status' => 'pending',
            'subtotal' => 100,
            'total' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $product->seller_id,
            'qty' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);
    }

    public function test_a_product_with_an_order_outranks_one_with_only_views(): void
    {
        $viewedOnly = $this->makeProduct('Viewed Only');
        $ordered = $this->makeProduct('Ordered');

        ProductView::create(['product_id' => $viewedOnly->id, 'session_id' => 'guest-1', 'viewed_at' => now()]);
        $this->makeOrderItem($ordered);

        $results = Product::trending();

        $this->assertSame($ordered->id, $results->first()->id);
    }

    public function test_views_outside_the_window_do_not_count(): void
    {
        $product = $this->makeProduct('Old View');
        ProductView::create(['product_id' => $product->id, 'session_id' => 'guest-1', 'viewed_at' => now()->subDays(30)]);

        $results = Product::trending(days: 7);

        $this->assertTrue($results->isEmpty());
    }

    public function test_the_score_is_cached_and_not_recomputed_within_the_ttl(): void
    {
        $product = $this->makeProduct('Cached Product');
        ProductView::create(['product_id' => $product->id, 'session_id' => 'guest-1', 'viewed_at' => now()]);

        $first = Product::trending();
        $this->assertCount(1, $first);

        // Wipe the underlying activity — if trending() were recomputing
        // instead of reading the cache, this would now return empty.
        ProductView::query()->delete();

        $second = Product::trending();
        $this->assertCount(1, $second);
        $this->assertSame($product->id, $second->first()->id);
    }
}
