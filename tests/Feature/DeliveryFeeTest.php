<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Support\DeliveryFeeCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Automatic, flat-rate delivery fee (App\Support\DeliveryFeeCalculator),
 * charged to the buyer only on delivery orders and folded into orders.total
 * alongside the item subtotal. Deliberately excluded from order_items.subtotal
 * so seller-facing revenue (SellerDashboard sums order_items.subtotal) is
 * never inflated by a fee that isn't the seller's money.
 */
class DeliveryFeeTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(?string $sellerMunicipality = 'Cantilan', float $price = 100): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co', 'municipality' => $sellerMunicipality]);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Test Product', 'price' => $price, 'stock' => 10, 'active' => true,
        ]);

        return [$product, $seller];
    }

    // ---- Calculator unit behavior ----

    public function test_same_municipality_is_the_local_rate(): void
    {
        config(['services.delivery_fee_local' => 30, 'services.delivery_fee_cross_town' => 60]);

        $this->assertSame(30.0, DeliveryFeeCalculator::estimate('Cantilan', 'Cantilan'));
    }

    public function test_different_municipality_is_the_cross_town_rate(): void
    {
        config(['services.delivery_fee_local' => 30, 'services.delivery_fee_cross_town' => 60]);

        $this->assertSame(60.0, DeliveryFeeCalculator::estimate('Cantilan', 'Lanuza'));
    }

    public function test_an_unset_seller_municipality_defaults_to_the_cross_town_rate(): void
    {
        config(['services.delivery_fee_local' => 30, 'services.delivery_fee_cross_town' => 60]);

        $this->assertSame(60.0, DeliveryFeeCalculator::estimate(null, 'Cantilan'));
    }

    // ---- Checkout integration ----

    public function test_a_pickup_order_never_gets_a_delivery_fee(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);
        \App\Models\PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);
        $point = \App\Models\PickupPoint::first();

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('pickupPointId', $point->id)
            ->call('checkout');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(0.0, (float) $order->delivery_fee);
        $this->assertSame((float) $order->subtotal, (float) $order->total);
    }

    public function test_a_local_delivery_order_gets_the_local_fee_added_to_the_total(): void
    {
        config(['services.delivery_fee_local' => 30, 'services.delivery_fee_cross_town' => 60]);

        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct(sellerMunicipality: 'Cantilan', price: 100);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryPurok', 'Purok 3')
            ->set('deliveryBarangay', 'Test Barangay')
            ->set('deliveryMunicipality', 'Cantilan')
            ->call('checkout');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(30.0, (float) $order->delivery_fee);
        $this->assertSame(130.0, (float) $order->total);
        $this->assertSame(100.0, (float) $order->subtotal);
    }

    public function test_a_cross_town_delivery_order_gets_the_higher_fee(): void
    {
        config(['services.delivery_fee_local' => 30, 'services.delivery_fee_cross_town' => 60]);

        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct(sellerMunicipality: 'Cantilan', price: 100);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryPurok', 'Purok 3')
            ->set('deliveryBarangay', 'Test Barangay')
            ->set('deliveryMunicipality', 'Lanuza')
            ->call('checkout');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(60.0, (float) $order->delivery_fee);
        $this->assertSame(160.0, (float) $order->total);
    }

    /**
     * The delivery fee belongs to logistics, not the seller — order_items
     * (what SellerDashboard sums for seller-facing revenue) must never
     * include it, only orders.total (what the buyer actually pays) does.
     */
    public function test_the_delivery_fee_never_leaks_into_the_order_items_subtotal(): void
    {
        config(['services.delivery_fee_local' => 30]);

        $buyer = User::factory()->create(['role' => 'buyer']);
        [$product] = $this->makeProduct(sellerMunicipality: 'Cantilan', price: 100);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryPurok', 'Purok 3')
            ->set('deliveryBarangay', 'Test Barangay')
            ->set('deliveryMunicipality', 'Cantilan')
            ->call('checkout');

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();
        $this->assertSame(100.0, (float) $order->items->first()->subtotal);
        $this->assertSame(130.0, (float) $order->total);
    }
}
