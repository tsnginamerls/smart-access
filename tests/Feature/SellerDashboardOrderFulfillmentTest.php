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
 * Regression test: SellerDashboard's pending-orders widget used to have its
 * own, independent implementation of confirmOrder()/markReady() that only
 * touched the single OrderItem clicked — unlike SellerOrders (the full
 * /seller/orders page), it never generated a pickup delivery_otp, never SMS'd
 * it, never auto-assigned a rider for delivery orders, and left sibling
 * items from the same multi-product checkout behind at 'pending'. A seller
 * using only the dashboard widget could mark an order "ready" that could
 * then never be completed, since confirmDelivery() checks delivery_otp
 * which was never set. Both components now share SellerOrderFulfillmentService.
 */
class SellerDashboardOrderFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private function makeSellerWithTwoItemOrder(): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        $productA = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Dried Mangoes', 'price' => 60, 'stock' => 10, 'active' => true,
        ]);
        $productB = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Banana Chips', 'price' => 40, 'stock' => 10, 'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'pickup',
        ]);
        $itemA = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productA->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 60, 'subtotal' => 60, 'seller_status' => 'pending',
        ]);
        $itemB = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productB->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 40, 'subtotal' => 40, 'seller_status' => 'pending',
        ]);

        return [$sellerUser, $order, $itemA, $itemB];
    }

    public function test_marking_ready_from_the_dashboard_widget_generates_a_pickup_otp(): void
    {
        [$sellerUser, $order, $itemA, $itemB] = $this->makeSellerWithTwoItemOrder();

        // Confirm first, matching the real flow (an order isn't "ready"-able
        // by the service until confirmed).
        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->call('confirmOrder', $itemA->id);
        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->call('confirmOrder', $itemB->id);

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->call('markReady', $itemA->id);

        $order->refresh();
        $this->assertSame('ready', $order->status);
        $this->assertNotNull($order->delivery_otp, 'delivery_otp should be generated when marking ready from the dashboard, matching the Orders page.');
        $this->assertNotNull($order->delivery_otp_expires_at);
    }

    public function test_confirming_one_item_from_the_dashboard_widget_confirms_its_sibling_items_too(): void
    {
        [$sellerUser, $order, $itemA, $itemB] = $this->makeSellerWithTwoItemOrder();

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->call('confirmOrder', $itemA->id);

        $this->assertSame('confirmed', $itemA->fresh()->seller_status);
        $this->assertSame(
            'confirmed',
            $itemB->fresh()->seller_status,
            'Both items share one order_id from one checkout — confirming via the dashboard widget must confirm the whole order, not just the clicked line.'
        );
    }

    public function test_an_order_marked_ready_via_the_dashboard_can_actually_be_completed(): void
    {
        [$sellerUser, $order, $itemA, $itemB] = $this->makeSellerWithTwoItemOrder();

        Livewire::actingAs($sellerUser)->test(\App\Livewire\SellerDashboard::class)->call('confirmOrder', $itemA->id);
        Livewire::actingAs($sellerUser)->test(\App\Livewire\SellerDashboard::class)->call('markReady', $itemA->id);

        $otp = $order->fresh()->delivery_otp;
        $this->assertNotNull($otp);

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerOrders::class)
            ->call('openOtpConfirm', $order->id)
            ->set('otpInput', $otp)
            ->call('confirmDelivery');

        $this->assertSame('completed', $order->fresh()->status);
    }
}
