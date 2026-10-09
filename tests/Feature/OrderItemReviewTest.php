<?php

namespace Tests\Feature;

use App\Livewire\BuyerOrders;
use App\Livewire\OrderItemReview;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TikTok-style reviewing from My Orders: quick stars or "Write review"
 * per product of a completed order (App\Livewire\OrderItemReview).
 */
class OrderItemReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create(['role' => 'buyer']);
    }

    private function order(string $status = 'completed', ?User $buyer = null, int $products = 1): Order
    {
        $seller = Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Nena Stall']);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true]);
        $order = Order::create([
            'buyer_id' => ($buyer ?? $this->buyer)->id, 'status' => $status, 'payment_method' => 'cod',
            'subtotal' => 100, 'total' => 100, 'completed_at' => now(),
        ]);
        for ($i = 0; $i < $products; $i++) {
            $product = Product::create([
                'seller_id' => $seller->id, 'category_id' => $category->id,
                'name_en' => 'Suman ' . $i, 'price' => 50, 'stock' => 10, 'active' => true,
            ]);
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
                'qty' => 1, 'unit_price' => 50, 'subtotal' => 50,
            ]);
        }

        return $order->load('items');
    }

    private function reviewer(Order $order, int $index = 0)
    {
        return Livewire::actingAs($this->buyer)->test(OrderItemReview::class, [
            'orderId' => $order->id, 'productId' => $order->items[$index]->product_id,
        ]);
    }

    public function test_tapping_a_star_saves_a_quick_rating_for_that_order(): void
    {
        $order = $this->order();

        $this->reviewer($order)->call('quickRate', 4)->assertSet('reviewed', true)->assertDispatched('review-saved');

        $review = Review::sole();
        $this->assertSame(4, (int) $review->rating);
        $this->assertSame($order->id, $review->order_id);
        $this->assertNull($review->body);
    }

    public function test_write_review_saves_stars_and_text_and_editing_updates_it(): void
    {
        $order = $this->order();

        $this->reviewer($order)->call('openModal')->set('rating', 5)->set('body', 'Presko kaayo!')->call('save')
            ->assertSet('showModal', false);
        $this->reviewer($order)->assertSet('rating', 5)->assertSet('body', 'Presko kaayo!')
            ->call('quickRate', 3);

        $review = Review::sole();
        $this->assertSame(3, (int) $review->rating);
        $this->assertSame('Presko kaayo!', $review->body, 'a quick re-rating keeps the written text');
    }

    public function test_a_rating_is_required(): void
    {
        $this->reviewer($this->order())->call('openModal')->set('body', 'No stars')->call('save')
            ->assertHasErrors('rating');

        $this->assertSame(0, Review::count());
    }

    public function test_only_the_buyers_own_completed_orders_can_be_reviewed(): void
    {
        $this->reviewer($this->order('ready'))->call('quickRate', 5);
        $this->assertSame(0, Review::count());

        $someoneElses = $this->order('completed', User::factory()->create(['role' => 'buyer']));
        $this->reviewer($someoneElses)->call('quickRate', 5);
        $this->assertSame(0, Review::count());
    }

    public function test_the_to_review_tab_shows_review_controls_and_drops_fully_reviewed_orders(): void
    {
        $order = $this->order(products: 2);

        Livewire::actingAs($this->buyer)->test(BuyerOrders::class)->set('filter', 'to_review')
            ->assertSee('Nena Stall')
            ->assertSee(__('reviews.write'))
            ->assertSee(__('reviews.quick'));

        foreach ($order->items as $i => $item) {
            $this->reviewer($order, $i)->call('quickRate', 5);
        }

        $this->assertSame([], Order::where('buyer_id', $this->buyer->id)->inBuyerTab('to_review')->pluck('id')->all());
    }
}
