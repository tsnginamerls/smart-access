<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Seller trust score + badges (panel feedback: trust/safety research in the
 * roadmap doc). Seller::trustScore() / trustBadges() — see that model for
 * the scoring formula.
 */
class SellerTrustBadgesTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(array $userAttrs = [], array $sellerAttrs = []): Seller
    {
        $user = User::factory()->create(array_merge(['role' => 'seller'], $userAttrs));
        return Seller::create(array_merge([
            'user_id' => $user->id,
            'business_name' => 'Test Seller Co',
        ], $sellerAttrs));
    }

    private function completeAnOrderFor(Seller $seller): void
    {
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Test Product', 'price' => 100, 'stock' => 10, 'active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $pickup = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);
        $order = Order::create([
            'order_number' => 'TEST-' . uniqid(),
            'buyer_id' => $buyer->id, 'pickup_point_id' => $pickup->id,
            'status' => 'completed', 'subtotal' => 100, 'total' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);
    }

    public function test_an_unverified_seller_with_no_history_has_a_low_trust_score(): void
    {
        $seller = $this->makeSeller(['id_verification_status' => 'unverified'], ['lgu_verified' => false]);

        $this->assertSame(0, $seller->trustScore());
    }

    public function test_lgu_and_id_verification_both_contribute_to_the_score(): void
    {
        $seller = $this->makeSeller(['id_verification_status' => 'verified'], ['lgu_verified' => true]);

        $this->assertSame(50, $seller->trustScore()); // 30 (LGU) + 20 (ID)
    }

    public function test_the_lgu_badge_never_shows_for_an_unverified_seller(): void
    {
        $seller = $this->makeSeller(['id_verification_status' => 'unverified'], ['lgu_verified' => false]);

        $this->assertFalse($seller->trustBadges()['lgu_verified']);
    }

    public function test_the_orders_completed_badge_only_appears_at_five_or_more(): void
    {
        $seller = $this->makeSeller();

        for ($i = 0; $i < 4; $i++) {
            $this->completeAnOrderFor($seller);
        }
        $this->assertNull($seller->trustBadges()['orders_completed']);

        $this->completeAnOrderFor($seller);
        $this->assertSame(5, $seller->trustBadges()['orders_completed']);
    }

    public function test_the_seller_profile_page_renders_earned_badges(): void
    {
        $seller = $this->makeSeller(['id_verification_status' => 'verified'], ['lgu_verified' => true]);

        $response = $this->get(route('sellers.profile', $seller));

        $response->assertOk();
        $response->assertSee(__('trust.lgu_verified'));
        $response->assertSee(__('trust.id_verified'));
    }
}
