<?php

namespace Tests\Feature;

use App\Livewire\SellerOrders;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/** The seller's Orders page opens on every tab, whatever mix of orders the seller has. */
class SellerOrdersTabsTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    public function test_every_tab_renders_with_pickup_delivery_and_completed_orders(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller, ['price' => 120]);
        $buyer = $this->buyer();
        $rider = User::factory()->create(['role' => 'buyer']);
        $rider->forceFill(['is_rider' => true, 'rider_status' => 'available', 'rider_guidelines_accepted_at' => now()])->save();

        $make = function (string $sellerStatus, string $orderStatus, string $fulfillment, array $extra = []) use ($buyer, $product, $seller) {
            $order = Order::create(array_merge([
                'buyer_id' => $buyer->id, 'status' => $orderStatus, 'subtotal' => 120, 'total' => 120,
                'payment_method' => 'cod', 'fulfillment_method' => $fulfillment,
                'delivery_address' => $fulfillment === 'delivery' ? 'Gamuton, Carrascal' : null,
            ], $extra));
            OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
                'qty' => 1, 'unit_price' => 120, 'subtotal' => 120, 'seller_status' => $sellerStatus]);

            return $order;
        };

        $make('pending', 'pending', 'pickup');
        $make('confirmed', 'confirmed', 'pickup', ['seller_confirmed_at' => now()]);
        $make('confirmed', 'confirmed', 'delivery', ['seller_confirmed_at' => now()]);
        $make('ready', 'ready', 'pickup', ['delivery_otp' => '123456', 'delivery_otp_expires_at' => now()->addDay()]);
        $make('ready', 'ready', 'delivery'); // waiting for a rider
        $make('ready', 'ready', 'delivery', ['rider_id' => $rider->id, 'delivery_status' => 'out_for_delivery', 'delivery_otp' => '654321', 'delivery_otp_expires_at' => now()->addDay()]);
        $make('ready', 'completed', 'pickup', ['completed_at' => now()]);
        $make('ready', 'completed', 'delivery', ['rider_id' => $rider->id, 'delivery_status' => 'delivered', 'completed_at' => now()]);

        $this->actingAs($seller->user)->get(route('seller.orders', ['filter' => 'ready']))->assertOk();

        $page = Livewire::actingAs($seller->user)->test(SellerOrders::class);
        foreach (['pending', 'confirmed', 'ready', 'all'] as $tab) {
            $page->set('filter', $tab)->assertOk();
        }
    }

    public function test_an_order_whose_product_was_deleted_still_shows(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller, ['name_en' => 'Ube Halaya', 'name_bisaya' => 'Ube Halaya']);
        $order = Order::create(['buyer_id' => $this->buyer()->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100,
            'payment_method' => 'cod', 'fulfillment_method' => 'pickup']);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed']);

        $product->delete(); // the seller removed the listing later; the order must stay readable

        Livewire::actingAs($seller->user)->test(SellerOrders::class)
            ->set('filter', 'confirmed')->assertOk()->assertSee('Ube Halaya');
        $this->actingAs($seller->user)->get(route('seller.orders', ['filter' => 'all']))->assertOk()->assertSee('Ube Halaya');
        $this->actingAs($seller->user)->get(route('seller.dashboard'))->assertOk();

        // The buyer's order pages stay readable too.
        $buyer = $order->buyer;
        $this->actingAs($buyer)->get(route('buyer.orders'))->assertOk();
        $this->actingAs($buyer)->get(route('buyer.order-detail', $order))->assertOk()->assertSee('Ube Halaya');
    }
}
