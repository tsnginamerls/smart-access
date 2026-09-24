<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression test: ReviewController's "must have purchased" guard only ran
 * when the request included an order_id, but the only client that calls
 * this endpoint (resources/js/app.js reviewsSection()) never sent one — so
 * the check was silently unreachable and any authenticated buyer could
 * review any product, purchased or not. The endpoint now resolves the
 * buyer's own completed order for this product server-side instead of
 * trusting client input.
 */
class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Cassava Cake', 'price' => 90, 'stock' => 10, 'active' => true,
        ]);
    }

    private function makeCompletedOrder(User $buyer, Product $product): Order
    {
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'completed', 'subtotal' => 90, 'total' => 90,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $product->seller_id,
            'qty' => 1, 'unit_price' => 90, 'subtotal' => 90, 'seller_status' => 'ready',
        ]);

        return $order;
    }

    public function test_a_buyer_who_completed_an_order_for_this_product_can_review_it(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = $this->makeCompletedOrder($buyer, $product);

        $response = $this->actingAs($buyer)->postJson("/api/products/{$product->id}/reviews", [
            'rating' => 5, 'body' => 'Sobrang sarap!',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id, 'user_id' => $buyer->id, 'order_id' => $order->id, 'rating' => 5,
        ]);
    }

    public function test_a_buyer_who_never_purchased_the_product_cannot_review_it(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->postJson("/api/products/{$product->id}/reviews", [
            'rating' => 5, 'body' => 'Never bought this but 5 stars anyway',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_an_order_that_is_not_yet_completed_does_not_count_as_a_purchase(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 90, 'total' => 90]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $product->seller_id,
            'qty' => 1, 'unit_price' => 90, 'subtotal' => 90, 'seller_status' => 'pending',
        ]);

        $response = $this->actingAs($buyer)->postJson("/api/products/{$product->id}/reviews", [
            'rating' => 5,
        ]);

        $response->assertStatus(403);
    }

    public function test_resubmitting_updates_the_existing_review_instead_of_creating_a_duplicate(): void
    {
        $product = $this->makeProduct();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->makeCompletedOrder($buyer, $product);

        $this->actingAs($buyer)->postJson("/api/products/{$product->id}/reviews", ['rating' => 3, 'body' => 'Okay lang']);
        $this->actingAs($buyer)->postJson("/api/products/{$product->id}/reviews", ['rating' => 5, 'body' => 'Actually great!']);

        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame(5, Review::first()->rating);
    }

    public function test_a_guest_cannot_submit_a_review(): void
    {
        $product = $this->makeProduct();

        $response = $this->postJson("/api/products/{$product->id}/reviews", ['rating' => 5]);

        $response->assertStatus(401);
    }
}
