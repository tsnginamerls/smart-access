<?php

namespace Tests\Feature;

use App\Livewire\BuyerDashboard;
use App\Livewire\ProductDetail;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Seller;
use App\Models\User;
use App\Services\ProductRecommender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Personalized recommendations (panel feedback item 7) — the buyer
 * dashboard's "Recommended for You" (ProductRecommender::forBuyer()) and the
 * product page's "Frequently Bought Together"
 * (ProductRecommender::boughtTogether()).
 */
class ProductRecommendationsTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name): Category
    {
        return Category::create(['name_en' => $name, 'slug' => str($name)->slug() . '-' . uniqid(), 'active' => true]);
    }

    private function product(string $name, ?Category $category = null, array $overrides = []): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => "{$name} Shop"]);

        return Product::create(array_merge([
            'seller_id'   => $seller->id,
            'category_id' => ($category ?? $this->category('Misc'))->id,
            'name_en'     => $name,
            'price'       => 100,
            'stock'       => 10,
            'active'      => true,
        ], $overrides));
    }

    /** One order (one seller's share of a checkout) containing $products. */
    private function order(User $buyer, array $products, string $status = 'completed', ?int $groupOrderId = null): Order
    {
        $order = Order::create([
            'buyer_id'       => $buyer->id,
            'status'         => $status,
            'subtotal'       => 100 * count($products),
            'total'          => 100 * count($products),
            'is_group_order' => $groupOrderId !== null,
            'group_order_id' => $groupOrderId,
        ]);

        foreach ($products as $product) {
            OrderItem::create([
                'order_id'   => $order->id,
                'product_id' => $product->id,
                'seller_id'  => $product->seller_id,
                'qty'        => 1,
                'unit_price' => 100,
                'subtotal'   => 100,
            ]);
        }

        return $order;
    }

    private function viewProduct(User $buyer, Product $product, int $times = 1, int $daysAgo = 0): void
    {
        for ($i = 0; $i < $times; $i++) {
            ProductView::create([
                'user_id'    => $buyer->id,
                'product_id' => $product->id,
                'viewed_at'  => now()->subDays($daysAgo)->subMinutes($i * 15),
            ]);
        }
    }

    private function recommendFor(User $buyer, int $limit = 4)
    {
        return app(ProductRecommender::class)->forBuyer($buyer, $limit);
    }

    private function buyer(): User
    {
        return User::factory()->create(['role' => 'buyer']);
    }

    // ── Recommended for You ─────────────────────────────────────────────

    public function test_the_product_a_buyer_views_most_is_recommended_first(): void
    {
        $buyer = $this->buyer();
        $category = $this->category('Fruits');
        $once = $this->product('Banana', $category);
        $often = $this->product('Mango', $category);

        $this->viewProduct($buyer, $once, 1);
        $this->viewProduct($buyer, $often, 3);

        $picks = $this->recommendFor($buyer);

        $this->assertSame($often->id, $picks[0]['product']->id);
        $this->assertSame(ProductRecommender::REASON_VIEWED, $picks[0]['reason']);
        $this->assertSame($once->id, $picks[1]['product']->id);
    }

    public function test_unseen_products_from_a_category_the_buyer_buys_from_are_recommended(): void
    {
        $buyer = $this->buyer();
        $vegetables = $this->category('Vegetables');
        $crafts = $this->category('Crafts');
        $bought = $this->product('Eggplant', $vegetables);
        $sameCategory = $this->product('Okra', $vegetables);
        $otherCategory = $this->product('Basket', $crafts);

        $this->order($buyer, [$bought]);

        $picks = $this->recommendFor($buyer);

        $this->assertSame($sameCategory->id, $picks[0]['product']->id);
        $this->assertSame(ProductRecommender::REASON_CATEGORY, $picks[0]['reason']);
        // The other category only appears as a filler, never as a personal pick.
        $other = $picks->firstWhere('product.id', $otherCategory->id);
        $this->assertNotSame(ProductRecommender::REASON_CATEGORY, $other['reason'] ?? null);
    }

    public function test_already_bought_inactive_and_sold_out_products_are_never_recommended(): void
    {
        $buyer = $this->buyer();
        $category = $this->category('Fruits');
        $bought = $this->product('Bought', $category);
        $inactive = $this->product('Inactive', $category, ['active' => false]);
        $soldOut = $this->product('Sold Out', $category, ['stock' => 0]);
        $available = $this->product('Available', $category);

        $this->order($buyer, [$bought]);
        $this->viewProduct($buyer, $bought, 5);
        $this->viewProduct($buyer, $inactive, 5);
        $this->viewProduct($buyer, $soldOut, 5);

        $ids = $this->recommendFor($buyer)->pluck('product.id');

        $this->assertNotContains($bought->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
        $this->assertNotContains($soldOut->id, $ids);
        $this->assertContains($available->id, $ids);
    }

    public function test_a_cancelled_order_does_not_count_as_a_purchase(): void
    {
        $buyer = $this->buyer();
        $product = $this->product('Cancelled Item', $this->category('Fruits'));

        $this->order($buyer, [$product], status: 'cancelled');

        // Not treated as bought — so it can still be recommended…
        $pick = $this->recommendFor($buyer)->firstWhere('product.id', $product->id);
        $this->assertNotNull($pick);
        // …but only as a filler: the cancelled order isn't a sign of interest either.
        $this->assertNotSame(ProductRecommender::REASON_CATEGORY, $pick['reason']);
    }

    public function test_views_older_than_the_window_are_ignored(): void
    {
        $buyer = $this->buyer();
        $product = $this->product('Old Interest', $this->category('Fruits'));

        $this->viewProduct($buyer, $product, 3, daysAgo: ProductRecommender::VIEW_WINDOW_DAYS + 5);

        $pick = $this->recommendFor($buyer)->firstWhere('product.id', $product->id);
        $this->assertNotSame(ProductRecommender::REASON_VIEWED, $pick['reason'] ?? null);
    }

    public function test_a_buyer_with_no_history_gets_trending_then_newest_products(): void
    {
        $buyer = $this->buyer();
        $category = $this->category('Fruits');
        $older = $this->product('Older', $category);
        $trending = $this->product('Trending', $category);
        $newest = $this->product('Newest', $category);

        // Someone else's activity makes one product trend.
        ProductView::create(['product_id' => $trending->id, 'session_id' => 'guest-1', 'viewed_at' => now()]);

        $picks = $this->recommendFor($buyer, limit: 3);

        $this->assertSame([$trending->id, $newest->id, $older->id], $picks->pluck('product.id')->all());
        $this->assertSame(
            [ProductRecommender::REASON_POPULAR, ProductRecommender::REASON_NEW, ProductRecommender::REASON_NEW],
            $picks->pluck('reason')->all(),
        );
    }

    public function test_personal_picks_are_topped_up_without_duplicates(): void
    {
        $buyer = $this->buyer();
        $viewed = $this->product('Viewed', $this->category('Fruits'));
        $this->product('Filler A', $this->category('Crafts'));
        $this->product('Filler B', $this->category('Crafts'));

        $this->viewProduct($buyer, $viewed);

        $picks = $this->recommendFor($buyer, limit: 3);

        $this->assertCount(3, $picks);
        $this->assertSame($viewed->id, $picks[0]['product']->id);
        $this->assertSame($picks->pluck('product.id')->unique()->count(), 3);
    }

    public function test_the_dashboard_shows_why_each_product_was_recommended(): void
    {
        $buyer = $this->buyer();
        $product = $this->product('Mango', $this->category('Fruits'));
        $this->viewProduct($buyer, $product, 2);

        Livewire::actingAs($buyer)
            ->test(BuyerDashboard::class)
            ->assertSee('Mango')
            ->assertSee(__('buyer.reason_viewed'))
            ->assertSee(__('buyer.recommended_subtitle'));
    }

    // ── Frequently Bought Together ──────────────────────────────────────

    public function test_products_bought_in_the_same_checkout_are_ranked_by_how_often(): void
    {
        $category = $this->category('Fruits');
        $mango = $this->product('Mango', $category);
        $often = $this->product('Often', $category);
        $once = $this->product('Once', $category);
        $never = $this->product('Never', $category);

        $this->order($this->buyer(), [$mango, $often]);
        $this->order($this->buyer(), [$mango, $often, $once]);
        $this->order($this->buyer(), [$never]);

        $ids = app(ProductRecommender::class)->boughtTogether($mango)->pluck('id')->all();

        $this->assertSame([$often->id, $once->id], $ids);
    }

    public function test_a_multi_seller_checkout_counts_as_one_basket(): void
    {
        // Each product has its own seller, so checkout split it into two
        // orders linked by group_order_id (BuyerCart::checkout()).
        $mango = $this->product('Mango');
        $basket = $this->product('Basket');
        $buyer = $this->buyer();

        $first = $this->order($buyer, [$mango]);
        $first->update(['is_group_order' => true, 'group_order_id' => $first->id]);
        $this->order($buyer, [$basket], groupOrderId: $first->id);

        $this->assertSame([$basket->id], app(ProductRecommender::class)->boughtTogether($mango)->pluck('id')->all());
        $this->assertSame([$mango->id], app(ProductRecommender::class)->boughtTogether($basket)->pluck('id')->all());
    }

    public function test_separate_checkouts_and_cancelled_orders_are_not_bought_together(): void
    {
        $mango = $this->product('Mango');
        $later = $this->product('Bought Later');
        $cancelled = $this->product('Cancelled');
        $buyer = $this->buyer();

        // Same buyer, but two separate checkouts.
        $this->order($buyer, [$mango]);
        $this->order($buyer, [$later]);
        $this->order($this->buyer(), [$mango, $cancelled], status: 'cancelled');

        $this->assertTrue(app(ProductRecommender::class)->boughtTogether($mango)->isEmpty());
    }

    public function test_bought_together_skips_inactive_and_sold_out_products(): void
    {
        $mango = $this->product('Mango');
        $inactive = $this->product('Inactive', null, ['active' => false]);
        $soldOut = $this->product('Sold Out', null, ['stock' => 0]);
        $available = $this->product('Available');

        $this->order($this->buyer(), [$mango, $inactive, $soldOut, $available]);

        $this->assertSame([$available->id], app(ProductRecommender::class)->boughtTogether($mango)->pluck('id')->all());
    }

    public function test_the_product_page_shows_the_section_only_when_there_is_data(): void
    {
        $mango = $this->product('Mango');
        $alone = $this->product('Alone');
        $partner = $this->product('Calamansi');
        $this->order($this->buyer(), [$mango, $partner]);

        Livewire::test(ProductDetail::class, ['product' => $mango])
            ->assertSee(__('product.bought_together'))
            ->assertSee('Calamansi');

        Livewire::test(ProductDetail::class, ['product' => $alone])
            ->assertDontSee(__('product.bought_together'));
    }

    public function test_you_might_also_like_skips_excluded_products(): void
    {
        $category = $this->category('Fruits');
        $mango = $this->product('Mango', $category);
        $shown = $this->product('Already Shown', $category);
        $other = $this->product('Other', $category);

        $ids = collect($this->getJson("/api/products/{$mango->id}/recommendations?exclude={$shown->id}")->json())->pluck('id');

        $this->assertNotContains($mango->id, $ids);
        $this->assertNotContains($shown->id, $ids);
        $this->assertContains($other->id, $ids);
    }
}
