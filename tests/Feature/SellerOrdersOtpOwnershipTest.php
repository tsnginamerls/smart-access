<?php

namespace Tests\Feature;

use App\Livewire\SellerOrders;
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
 * Regression test for an IDOR: openOtpConfirm()/confirmDelivery() previously
 * had no seller-ownership check at all (every other action in SellerOrders
 * does), so any authenticated seller who knew/guessed another buyer's
 * 6-digit pickup OTP could mark an order that wasn't theirs as completed.
 */
class SellerOrdersOtpOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);

        return [$sellerUser, $seller];
    }

    private function makeReadyPickupOrder(Seller $seller, string $otp = '123456'): Order
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Dried Fish', 'price' => 80, 'stock' => 10, 'active' => true,
        ]);

        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 80, 'total' => 80,
            'fulfillment_method' => 'pickup',
            'delivery_otp' => $otp, 'delivery_otp_expires_at' => now()->addHours(24),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 80, 'subtotal' => 80, 'seller_status' => 'ready',
        ]);

        return $order;
    }

    public function test_a_seller_cannot_open_the_otp_confirm_dialog_for_another_sellers_order(): void
    {
        [, $ownerSeller] = $this->makeSeller();
        $order = $this->makeReadyPickupOrder($ownerSeller);

        [$otherSellerUser] = $this->makeSeller();

        Livewire::actingAs($otherSellerUser)
            ->test(SellerOrders::class)
            ->call('openOtpConfirm', $order->id)
            ->assertSet('confirmingOrderId', null);

        $this->assertSame('ready', $order->fresh()->status);
    }

    public function test_a_seller_cannot_complete_another_sellers_order_even_with_the_correct_otp(): void
    {
        [, $ownerSeller] = $this->makeSeller();
        $order = $this->makeReadyPickupOrder($ownerSeller, '654321');

        [$otherSellerUser] = $this->makeSeller();

        // Simulate directly tampering with the public property (bypassing
        // openOtpConfirm() entirely) since it's client-settable via Livewire.
        Livewire::actingAs($otherSellerUser)
            ->test(SellerOrders::class)
            ->set('confirmingOrderId', $order->id)
            ->set('otpInput', '654321')
            ->call('confirmDelivery');

        $this->assertSame('ready', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivery_otp);
    }

    public function test_the_owning_seller_can_still_complete_their_own_order_with_the_correct_otp(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $order = $this->makeReadyPickupOrder($seller, '111222');

        Livewire::actingAs($sellerUser)
            ->test(SellerOrders::class)
            ->call('openOtpConfirm', $order->id)
            ->assertSet('confirmingOrderId', $order->id)
            ->set('otpInput', '111222')
            ->call('confirmDelivery');

        $this->assertSame('completed', $order->fresh()->status);
    }
}
