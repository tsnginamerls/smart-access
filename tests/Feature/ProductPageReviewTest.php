<?php

namespace Tests\Feature;

use App\Livewire\OrderItemReview;
use App\Livewire\ProductDetail;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The product page only lets a buyer who received the product review it (no API call, no "Unauthenticated."). */
class ProductPageReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall']);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food', 'active' => true]);
        $this->product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Suman', 'price' => 50, 'stock' => 5, 'active' => true]);
    }

    private function buyerWithOrder(string $status): User
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => $status, 'subtotal' => 50, 'total' => 50, 'completed_at' => $status === 'completed' ? now() : null]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $this->product->id, 'seller_id' => $this->product->seller_id, 'qty' => 1, 'unit_price' => 50, 'subtotal' => 50]);

        return $buyer;
    }

    public function test_a_buyer_with_a_completed_order_gets_the_review_component(): void
    {
        Livewire::actingAs($this->buyerWithOrder('completed'))
            ->test(ProductDetail::class, ['product' => $this->product])
            ->assertSee(__('product.review_yours'))
            ->assertSeeLivewire(OrderItemReview::class)
            ->assertDontSee('Unauthenticated');
    }

    public function test_a_buyer_whose_order_is_not_completed_cannot_review(): void
    {
        Livewire::actingAs($this->buyerWithOrder('ready'))
            ->test(ProductDetail::class, ['product' => $this->product])
            ->assertSee(__('product.review_only_buyers'))
            ->assertDontSeeLivewire(OrderItemReview::class);
    }

    public function test_guests_and_sellers_see_no_review_form(): void
    {
        $this->get(route('products.show', $this->product))
            ->assertOk()->assertSee(__('product.review_login'))->assertDontSee('Submit Review');

        Livewire::actingAs(User::factory()->create(['role' => 'seller']))
            ->test(ProductDetail::class, ['product' => $this->product])
            ->assertDontSee(__('product.review_only_buyers'))
            ->assertDontSeeLivewire(OrderItemReview::class);
    }

    public function test_a_saved_review_shows_up_in_the_list(): void
    {
        $buyer = $this->buyerWithOrder('completed');
        $page = Livewire::actingAs($buyer)->test(ProductDetail::class, ['product' => $this->product]);

        Livewire::actingAs($buyer)
            ->test(OrderItemReview::class, ['orderId' => Order::sole()->id, 'productId' => $this->product->id])
            ->call('openModal')->set('rating', 5)->set('body', 'Lami kaayo!')->call('save');

        $page->dispatch('review-saved')->assertSee('Lami kaayo!');
    }
}
