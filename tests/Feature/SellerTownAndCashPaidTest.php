<?php

namespace Tests\Feature;

use App\Livewire\RiderDashboard;
use App\Livewire\SellerOrders;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Support\DeliveryFeeCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sellers with only an old free-text address get their town (so local
 * deliveries are charged the local fee), and cash orders are recorded as
 * paid once the cash changes hands.
 */
class SellerTownAndCashPaidTest extends TestCase
{
    use RefreshDatabase;

    private function runBackfill(): void
    {
        (require database_path('migrations/2026_10_17_000000_backfill_seller_towns_and_cash_payments.php'))->up();
    }

    private function legacySeller(string $address): Seller
    {
        $seller = Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Old Stall']);
        // Straight to the table, like the rows created before structured addresses existed.
        DB::table('sellers')->where('id', $seller->id)->update(['address' => $address, 'municipality' => null, 'barangay' => null]);

        return $seller->fresh();
    }

    public function test_the_town_and_an_official_barangay_are_taken_from_the_old_address(): void
    {
        $adlay = $this->legacySeller('Adlay, Carrascal, Surigao del Sur');
        $poblacion = $this->legacySeller('Barangay Poblacion, Carrascal, Surigao del Sur');
        $none = $this->legacySeller('Somewhere far away');
        $twoTowns = $this->legacySeller('Near Madrid and Carmen');

        $this->runBackfill();

        $this->assertSame(['Carrascal', 'Adlay'], [$adlay->fresh()->municipality, $adlay->fresh()->barangay]);
        // "Poblacion" isn't one Carrascal barangay (there are several "(Pob.)"
        // ones), so it stays as text and the address still reads the same.
        $poblacion = $poblacion->fresh();
        $this->assertSame('Carrascal', $poblacion->municipality);
        $this->assertNull($poblacion->barangay);
        $this->assertSame('Barangay Poblacion, Carrascal, Surigao del Sur', $poblacion->pickupAddress());
        $this->assertNull($none->fresh()->municipality);
        $this->assertNull($twoTowns->fresh()->municipality, 'an ambiguous address is left for the seller to set');
    }

    public function test_a_backfilled_seller_gets_the_local_delivery_fee(): void
    {
        $seller = $this->legacySeller('Adlay, Carrascal, Surigao del Sur');
        $this->assertSame((float) config('services.delivery_fee_cross_town'), DeliveryFeeCalculator::estimate($seller->municipality, 'Carrascal'));

        $this->runBackfill();

        $this->assertSame((float) config('services.delivery_fee_local'), DeliveryFeeCalculator::estimate($seller->fresh()->municipality, 'Carrascal'));
    }

    public function test_completed_cash_orders_become_paid_but_uncollected_cod_and_gcash_do_not(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $make = fn (array $a) => Order::create(array_merge(['buyer_id' => $buyer->id, 'subtotal' => 50, 'total' => 50, 'status' => 'completed', 'payment_method' => 'cod'], $a));

        $pickup = $make(['fulfillment_method' => 'pickup']);
        $collected = $make(['fulfillment_method' => 'delivery', 'cod_collected' => true]);
        $notCollected = $make(['fulfillment_method' => 'delivery', 'cod_collected' => false]);
        $open = $make(['status' => 'ready']);
        $gcash = $make(['payment_method' => 'gcash', 'payment_status' => 'unpaid']);

        $this->runBackfill();

        $this->assertSame('paid', $pickup->fresh()->payment_status);
        $this->assertSame('paid', $collected->fresh()->payment_status);
        $this->assertSame('unpaid', $notCollected->fresh()->payment_status);
        $this->assertSame('unpaid', $open->fresh()->payment_status);
        $this->assertSame('unpaid', $gcash->fresh()->payment_status);
    }

    private function deliveryOrderFor(User $rider): Order
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Stall', 'municipality' => 'Carrascal']);
        $category = Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Puto', 'price' => 50, 'stock' => 5, 'active' => true]);
        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id, 'status' => 'ready', 'subtotal' => 50, 'total' => 80,
            'payment_method' => 'cod', 'fulfillment_method' => 'delivery', 'delivery_address' => 'Adlay, Carrascal',
            'rider_id' => $rider->id, 'delivery_status' => 'out_for_delivery',
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id, 'qty' => 1, 'unit_price' => 50, 'subtotal' => 50]);

        return $order;
    }

    public function test_cash_on_delivery_is_paid_when_the_rider_delivers_and_confirms_collection(): void
    {
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);
        $order = $this->deliveryOrderFor($rider);

        Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->call('openDeliverModal', $order->id)
            ->set('codCollectedInput', true)
            ->call('deliverWithProof');

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_cash_is_paid_when_the_buyer_collects_a_pickup_order_with_the_code(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Stall', 'municipality' => 'Cantilan', 'lgu_verified' => true]);
        $category = Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Puto', 'price' => 50, 'stock' => 5, 'active' => true]);
        $order = Order::create([
            'buyer_id' => User::factory()->create(['role' => 'buyer'])->id, 'status' => 'ready', 'subtotal' => 50, 'total' => 50,
            'payment_method' => 'cod', 'fulfillment_method' => 'pickup', 'delivery_otp' => '123456', 'delivery_otp_expires_at' => now()->addHour(),
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id, 'qty' => 1, 'unit_price' => 50, 'subtotal' => 50, 'seller_status' => 'ready']);

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)
            ->call('openOtpConfirm', $order->id)
            ->set('otpInput', '123456')
            ->call('confirmDelivery');

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }
}
