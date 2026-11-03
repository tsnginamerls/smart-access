<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Recently Viewed" tracking (panel feedback item 7). Views are recorded on
 * ProductDetail::mount() and Api\ProductController::show(); recall is via
 * Product::recentlyViewedFor() and GET /api/products/recently-viewed.
 */
class ProductViewTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(string $name = 'Test Product'): Product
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

    public function test_visiting_a_product_page_records_a_view_for_a_logged_in_buyer(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct();

        Livewire::actingAs($buyer)->test(\App\Livewire\ProductDetail::class, ['product' => $product]);

        $this->assertDatabaseHas('product_views', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_a_repeat_view_within_ten_minutes_is_not_double_counted(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct();

        ProductView::record($product->id, $buyer->id, null);
        ProductView::record($product->id, $buyer->id, null);

        $this->assertSame(1, ProductView::where('user_id', $buyer->id)->where('product_id', $product->id)->count());
    }

    public function test_recently_viewed_returns_products_most_recent_first_deduplicated(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $older = $this->makeProduct('Older Product');
        $newer = $this->makeProduct('Newer Product');

        ProductView::create(['user_id' => $buyer->id, 'product_id' => $older->id, 'viewed_at' => now()->subMinutes(30)]);
        ProductView::create(['user_id' => $buyer->id, 'product_id' => $newer->id, 'viewed_at' => now()->subMinutes(5)]);
        // A second, older view of the same "older" product should not create a duplicate entry in the result.
        ProductView::create(['user_id' => $buyer->id, 'product_id' => $older->id, 'viewed_at' => now()->subMinutes(20)]);

        $results = Product::recentlyViewedFor($buyer->id, null);

        $this->assertCount(2, $results);
        $this->assertSame($newer->id, $results->first()->id);
        $this->assertSame($older->id, $results->last()->id);
    }

    public function test_recently_viewed_api_endpoint_returns_the_current_buyers_history(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct();
        ProductView::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'viewed_at' => now()]);

        $response = $this->actingAs($buyer)->getJson('/api/products/recently-viewed');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $product->id]);
    }

    /**
     * Regression: the Recently Viewed rail's Alpine.js template used to build
     * its image src as '/storage/' + thumbnail — only ever correct against
     * the local disk, and silently broken once files live on R2 in
     * production. thumbnail_url (Product::getThumbnailUrlAttribute(),
     * appended to every Product's JSON) is what the frontend now uses instead.
     */
    public function test_recently_viewed_api_response_includes_a_real_thumbnail_url(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct();
        $product->update(['thumbnail' => 'products/test-thumb.jpg']);
        ProductView::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'viewed_at' => now()]);

        $response = $this->actingAs($buyer)->getJson('/api/products/recently-viewed');

        $response->assertOk();
        $response->assertJsonFragment(['thumbnail_url' => storage_url('products/test-thumb.jpg')]);
    }
}
