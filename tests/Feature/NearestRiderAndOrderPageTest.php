<?php

namespace Tests\Feature;

use App\Livewire\BuyerOrderDetail;
use App\Livewire\RiderDashboard;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\RiderAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NearestRiderAndOrderPageTest extends TestCase
{
    use RefreshDatabase;

    private function rider(string $town, ?array $at = null, bool $fresh = true): User
    {
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => $town, 'rider_guidelines_accepted_at' => now()]);
        if ($at) {
            $rider->forceFill(['latitude' => $at[0], 'longitude' => $at[1], 'location_updated_at' => $fresh ? now() : now()->subHours(3)])->save();
        }

        return $rider;
    }

    private function seller(string $town, ?array $pin = null): Seller
    {
        return Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall', 'municipality' => $town,
            'latitude' => $pin[0] ?? null, 'longitude' => $pin[1] ?? null]);
    }

    public function test_the_rider_closest_to_the_seller_wins(): void
    {
        $seller = $this->seller('Cantilan', [9.3356, 125.9769]);
        $far = $this->rider('Cantilan', [9.2322, 126.0592]);    // fresh fix in Lanuza
        $near = $this->rider('Lanuza', [9.3360, 125.9770]);     // fresh fix right next to the seller

        $this->assertSame($near->id, app(RiderAssignmentService::class)->findBestAvailableRider('Cantilan', $seller)->id);
    }

    public function test_an_old_location_falls_back_to_the_riders_home_town(): void
    {
        $seller = $this->seller('Carmen', [9.2289, 126.0167]);
        $stale = $this->rider('Lanuza', [9.2290, 126.0168], fresh: false); // was near, 3 hours ago
        $local = $this->rider('Carmen');

        $this->assertSame($local->id, app(RiderAssignmentService::class)->findBestAvailableRider('Carmen', $seller)->id);
    }

    public function test_a_busy_nearby_rider_can_lose_to_an_idle_one_slightly_farther(): void
    {
        $seller = $this->seller('Madrid', [9.2619, 125.9647]);
        $busy = $this->rider('Madrid', [9.2620, 125.9648]);
        $idle = $this->rider('Madrid', [9.2700, 125.9700]); // ~1 km away
        foreach (range(1, 2) as $i) {
            Order::create(['buyer_id' => User::factory()->create()->id, 'status' => 'ready', 'subtotal' => 1, 'total' => 1,
                'fulfillment_method' => 'delivery', 'rider_id' => $busy->id, 'delivery_status' => 'assigned']);
        }

        $this->assertSame($idle->id, app(RiderAssignmentService::class)->findBestAvailableRider('Madrid', $seller)->id);
    }

    public function test_riders_share_their_location_only_inside_the_service_area(): void
    {
        $rider = $this->rider('Carrascal');

        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('updateLocation', 9.37, 125.95);
        $this->assertEqualsWithDelta(9.37, (float) $rider->fresh()->latitude, 0.0001);
        $this->assertNotNull($rider->fresh()->location_updated_at);

        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('updateLocation', 14.6, 120.98); // Manila
        $this->assertEqualsWithDelta(9.37, (float) $rider->fresh()->latitude, 0.0001);
    }

    public function test_buyers_can_cancel_from_the_order_page_and_stock_returns(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->seller('Cantilan');
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food', 'active' => true]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Suman', 'price' => 50, 'stock' => 3, 'active' => true]);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id, 'qty' => 2, 'unit_price' => 50, 'subtotal' => 100]);

        $page = Livewire::actingAs($buyer)->test(BuyerOrderDetail::class, ['order' => $order])
            ->assertSee(__('buyer.progress_placed'))
            ->call('cancelOrder')
            ->assertDispatched('toast', type: 'success')
            ->assertSee(__('buyer.progress_cancelled'));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);

        $page->call('cancelOrder')->assertDispatched('toast', type: 'error'); // already cancelled: no second restock
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertStringNotContainsString("localStorage.getItem('token')", $page->html());
    }
}
