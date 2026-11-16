<?php

namespace Tests\Feature;

use App\Livewire\AdminRiders;
use App\Livewire\BuyerCart;
use App\Livewire\ProductDetail;
use App\Livewire\ProductGrid;
use App\Livewire\RiderDashboard;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Rider accounts are dedicated, delivery-only logins created by an admin:
 * they only get the Rider Dashboard and can never shop (a rider who wants
 * to buy uses a separate buyer account). Also covers the per-town rider
 * dashboard (Carrascal → Lanuza).
 */
class RiderOnlyAccountTest extends TestCase
{
    use RefreshDatabase;

    private function rider(array $attrs = []): User
    {
        $rider = User::factory()->create(['role' => 'buyer'] + $attrs);
        $rider->forceFill(['is_rider' => true])->save();

        return $rider;
    }

    private function product(?string $town = null, int $stock = 10): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Shop ' . uniqid(), 'municipality' => $town]);
        $category = Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Thing', 'price' => 100, 'stock' => $stock, 'active' => true,
        ]);
    }

    private function deliveryFor(User $rider, string $pickupTown, ?string $buyerTown, string $stage = 'assigned'): Order
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'municipality' => $buyerTown]);
        $product = $this->product($pickupTown);

        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Somewhere',
            'rider_id' => $rider->id, 'delivery_status' => $stage, 'assigned_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $product->seller_id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100,
        ]);

        return $order;
    }

    // ---- One dashboard only ----

    public function test_rider_login_lands_on_the_rider_dashboard(): void
    {
        $this->rider(['phone' => '09170000001', 'password' => Hash::make('secret123')]);

        $rider = User::where('phone', '09170000001')->firstOrFail();
        $this->post(route('login.post'), ['login' => '09170000001', 'password' => 'secret123'])
            ->assertRedirect(route('rider-code.form'));
        $code = \App\Models\AdminTwoFactorCode::where('user_id', $rider->id)->latest('id')->value('code');

        $this->post(route('rider-code.verify'), ['code' => $code])->assertRedirect(route('rider.dashboard'));
    }

    public function test_rider_is_bounced_from_every_buyer_page(): void
    {
        $rider = $this->rider();

        foreach (['buyer.dashboard', 'buyer.cart', 'buyer.orders'] as $route) {
            $this->actingAs($rider)->get(route($route))->assertRedirect(route('rider.dashboard'));
        }
    }

    public function test_rider_menu_shows_rider_label_and_no_buyer_links(): void
    {
        $rider = $this->rider();

        $this->actingAs($rider)->get(route('home'))
            ->assertOk()
            ->assertSee(route('rider.dashboard'))
            ->assertDontSee(route('buyer.dashboard'))
            ->assertDontSee(route('buyer.orders'));
    }

    public function test_regular_buyer_still_sees_buyer_pages(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->get(route('buyer.dashboard'))->assertOk();
        $this->actingAs($buyer)->get(route('home'))->assertSee(route('buyer.orders'));
    }

    // ---- Riders can't order ----

    public function test_rider_cannot_quick_add_or_add_to_cart_or_buy_now(): void
    {
        $rider = $this->rider();
        $product = $this->product('Cantilan');

        Livewire::actingAs($rider)->test(ProductGrid::class)->call('quickAdd', $product->id);
        Livewire::actingAs($rider)->test(ProductDetail::class, ['product' => $product])->call('addToCart');
        Livewire::actingAs($rider)->test(ProductDetail::class, ['product' => $product])->call('buyNow')->assertNoRedirect();

        $this->assertSame(0, CartItem::count());
    }

    public function test_rider_cannot_check_out_even_with_leftover_cart_items(): void
    {
        $rider = $this->rider();
        $product = $this->product('Cantilan');
        $item = CartItem::create(['user_id' => $rider->id, 'product_id' => $product->id, 'qty' => 1]);

        Livewire::actingAs($rider)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [$item->id])
            ->set('fulfillmentMethod', 'pickup')
            ->call('checkout');

        $this->assertSame(0, Order::count());
    }

    public function test_rider_gets_403_from_the_cart_and_order_api(): void
    {
        $rider = $this->rider();
        $product = $this->product('Cantilan');

        $this->actingAs($rider, 'sanctum')->getJson('/api/cart')->assertForbidden();
        $this->actingAs($rider, 'sanctum')->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertForbidden();
        $this->actingAs($rider, 'sanctum')->postJson('/api/orders', [])->assertForbidden();
    }

    // ---- Admin creates dedicated rider accounts ----

    public function test_admin_creates_a_verified_delivery_only_rider_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->call('openCreate')
            ->set('newName', 'Rider Madrid')
            ->set('newPhone', '09179998888')
            ->set('newEmail', 'rider.madrid@gmail.com')
            ->set('newPassword', 'temp-pass-1')
            ->set('newMunicipality', 'Madrid')
            ->set('newVehicleType', 'tricycle')
            ->call('createRider')
            ->assertHasNoErrors()
            ->assertSet('showCreate', false);

        $rider = User::where('phone', '09179998888')->firstOrFail();
        $this->assertTrue($rider->isRider());
        $this->assertSame('Madrid', $rider->municipality);
        $this->assertSame('verified', $rider->id_verification_status);
        $this->assertSame('rider', $rider->roleLabel());
        $this->assertTrue(Hash::check('temp-pass-1', $rider->password));
    }

    public function test_create_rider_rejects_a_phone_already_used_by_a_buyer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'buyer', 'phone' => '09171112222']);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->set('newName', 'Dup')
            ->set('newPhone', '09171112222')
            ->set('newPassword', 'temp-pass-1')
            ->set('newMunicipality', 'Carmen')
            ->call('createRider')
            ->assertHasErrors(['newPhone']);
    }

    public function test_an_account_that_already_shops_is_not_converted_into_a_rider(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $this->product()->id, 'qty' => 1]);

        Livewire::actingAs($admin)->test(AdminRiders::class)->call('toggleRider', $buyer->id);

        $this->assertFalse($buyer->fresh()->is_rider);
    }

    // ---- Per-town dashboard ----

    public function test_dashboard_counts_active_deliveries_per_town_and_filters_by_town(): void
    {
        $rider = $this->rider(['municipality' => 'Cantilan']);
        $local = $this->deliveryFor($rider, 'Cantilan', 'Cantilan');
        $cross = $this->deliveryFor($rider, 'Lanuza', 'Carrascal', 'picked_up');

        $component = Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->assertViewHas('activeByTown', fn ($counts) => $counts['Cantilan'] === 1 && $counts['Lanuza'] === 1 && $counts['Madrid'] === 0)
            ->assertSee(__('delivery.route_local'))
            ->assertSee(__('delivery.route_cross_town'));

        $component->set('townFilter', 'Lanuza')
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$cross->id]);

        $component->set('townFilter', 'all')->set('stageFilter', 'assigned')
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$local->id]);
    }

    public function test_home_town_pickups_are_listed_first(): void
    {
        $rider = $this->rider(['municipality' => 'Carmen']);
        $home = $this->deliveryFor($rider, 'Carmen', 'Carmen');
        $this->travel(1)->minutes();
        $this->deliveryFor($rider, 'Madrid', 'Madrid'); // newer, but not home town

        Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->assertViewHas('orders', fn ($orders) => $orders->first()->id === $home->id);
    }
}
