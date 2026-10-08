<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Livewire\BuyerOrderDetail;
use App\Models\CartItem;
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
 * Pickup happens at the seller's own location (no shared pickup points):
 * the buyer sees the seller's address, a Maps link and phone at checkout
 * and on the order page, and cash on a pickup order reads "Cash", not
 * "Cash on Delivery".
 */
class PickupAtSellerTest extends TestCase
{
    use RefreshDatabase;

    private function seller(array $overrides = [], ?string $phone = null): Seller
    {
        $user = User::factory()->create([
            'role'  => 'seller',
            'phone' => $phone ?? '09' . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT),
        ]);

        return Seller::create(array_merge([
            'user_id'       => $user->id,
            'business_name' => "Nena's Kakanin",
            'purok'         => 'Purok 3',
            'barangay'      => 'Magosilom',
            'municipality'  => 'Cantilan',
        ], $overrides));
    }

    private function product(Seller $seller): Product
    {
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Suman', 'price' => 50, 'stock' => 10, 'active' => true,
        ]);
    }

    private function order(Seller $seller, User $buyer, string $fulfillment, string $payment = 'cod'): Order
    {
        $product = $this->product($seller);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending', 'payment_method' => $payment,
            'subtotal' => 50, 'total' => 50, 'fulfillment_method' => $fulfillment,
            'delivery_address' => $fulfillment === 'delivery' ? 'Purok 1, Brgy. X, Carmen' : null,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 50, 'subtotal' => 50,
        ]);

        return $order;
    }

    public function test_seller_pickup_address_and_maps_link(): void
    {
        $seller = $this->seller();
        $this->assertStringContainsString('Brgy. Magosilom, Cantilan', $seller->pickupAddress());
        $this->assertStringContainsString('google.com/maps/search', $seller->mapsUrl());
        $this->assertStringContainsString(rawurlencode('Purok 3'), $seller->mapsUrl());

        $pinned = $this->seller(['latitude' => 9.3346, 'longitude' => 125.9777]);
        $this->assertStringEndsWith(rawurlencode('9.3346,125.9777'), $pinned->mapsUrl());

        $nowhere = $this->seller(['purok' => null, 'barangay' => null, 'municipality' => null]);
        $this->assertNull($nowhere->pickupAddress());
        $this->assertNull($nowhere->mapsUrl());
    }

    public function test_checkout_shows_the_sellers_location_and_cash_for_pickup(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->product($this->seller(phone: '09171234567'));
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->call('proceedToCheckout')
            ->assertSee(__('buyer.pickup_location_heading'))
            ->assertSee("Nena's Kakanin")
            ->assertSee('Brgy. Magosilom, Cantilan')
            ->assertSee('09171234567')
            ->assertSee(__('buyer.open_in_maps'))
            ->assertSee(__('buyer.payment_method_cash'))
            ->assertDontSee(__('buyer.payment_method_cod'))
            ->set('fulfillmentMethod', 'delivery')
            ->assertSee(__('buyer.payment_method_cod'))
            ->assertDontSee(__('buyer.pickup_location_heading'));
    }

    public function test_the_order_page_shows_where_to_pick_up(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = $this->order($this->seller(), $buyer, 'pickup');

        Livewire::actingAs($buyer)
            ->test(BuyerOrderDetail::class, ['order' => $order])
            ->assertSee(__('buyer.pickup_location_label'))
            ->assertSee('Brgy. Magosilom, Cantilan')
            ->assertSee(__('buyer.payment_method_cash'));
    }

    public function test_a_delivery_order_page_shows_no_pickup_location_and_says_cash_on_delivery(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = $this->order($this->seller(), $buyer, 'delivery');

        Livewire::actingAs($buyer)
            ->test(BuyerOrderDetail::class, ['order' => $order])
            ->assertDontSee(__('buyer.pickup_location_label'))
            ->assertSee(__('buyer.payment_method_cod'));
    }

    public function test_payment_labels(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->seller();

        $this->assertSame(__('buyer.payment_method_cash'), $this->order($seller, $buyer, 'pickup')->paymentMethodLabel());
        $this->assertSame(__('buyer.payment_method_cod'), $this->order($seller, $buyer, 'delivery')->paymentMethodLabel());
        $this->assertSame(__('buyer.payment_method_gcash'), $this->order($seller, $buyer, 'pickup', 'gcash')->paymentMethodLabel());
    }
}
