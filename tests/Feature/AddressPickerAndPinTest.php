<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Support\Locations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * IT-expert feedback: Province → Municipality → Barangay with the barangay
 * list following the chosen town, and buyers can pin their location on a
 * map (registration + checkout; the rider navigates to the pin).
 */
class AddressPickerAndPinTest extends TestCase
{
    use RefreshDatabase;

    private function registerBuyer(array $overrides = [])
    {
        Storage::fake('local');
        Storage::fake('public');

        return $this->post(route('register.post'), array_merge([
            'name' => 'Juan Buyer', 'phone' => '09111119001', 'email' => 'juan9001@example.com',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'role' => 'buyer',
            'id_type' => 'national_id', 'id_number' => '1234-5678-9012',
            'id_document' => UploadedFile::fake()->image('id.jpg'),
            'id_document_back' => UploadedFile::fake()->image('id-back.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'purok' => 'Purok 3', 'barangay' => 'Tag-anito', 'municipality' => 'Carrascal',
        ], $overrides));
    }

    private function cart(User $buyer): void
    {
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall', 'municipality' => 'Cantilan']);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Suman', 'price' => 50, 'stock' => 5, 'active' => true]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);
    }

    // ── Data ────────────────────────────────────────────────────────────

    public function test_every_service_town_has_its_official_barangay_count(): void
    {
        $this->assertSame(
            ['Carrascal' => 14, 'Cantilan' => 17, 'Madrid' => 14, 'Carmen' => 8, 'Lanuza' => 13],
            array_map('count', Locations::all()),
        );
        $this->assertEqualsCanonicalizing(Seller::MUNICIPALITIES, array_keys(Locations::all()));
        $this->assertTrue(Locations::isBarangayOf('Gamuton', 'Lanuza'));
        $this->assertTrue(Locations::isBarangayOf('Gamuton', 'Carrascal'), 'same name exists in two towns');
        $this->assertFalse(Locations::isBarangayOf('Tag-anito', 'Lanuza'));
    }

    // ── Registration ────────────────────────────────────────────────────

    public function test_registration_shows_province_municipality_barangay_and_the_map(): void
    {
        $html = $this->get(route('register'))->assertOk()->getContent();

        $this->assertStringContainsString('name="barangay"', $html);
        $this->assertStringContainsString('Embarcadero (Pob.)', $html, 'the barangay lists are sent to the page');
        $this->assertStringContainsString('window.smPinMap', $html);
        $this->assertStringContainsString('name="latitude"', $html);
    }

    public function test_a_barangay_from_another_town_is_rejected(): void
    {
        $this->registerBuyer(['barangay' => 'Sibahay', 'municipality' => 'Carrascal'])
            ->assertSessionHasErrors('barangay');
        $this->assertDatabaseMissing('users', ['phone' => '09111119001']);
    }

    public function test_the_optional_pin_is_saved_to_the_account(): void
    {
        $this->registerBuyer(['latitude' => 9.3701234, 'longitude' => 125.9501234])->assertSessionDoesntHaveErrors();

        $user = User::where('phone', '09111119001')->firstOrFail();
        $this->assertEqualsWithDelta(9.3701234, (float) $user->latitude, 0.0000001);
        $this->assertEqualsWithDelta(125.9501234, (float) $user->longitude, 0.0000001);
        $this->assertSame('pending', $user->id_verification_status);
    }

    public function test_registering_without_a_pin_still_works_but_a_pin_far_away_is_rejected(): void
    {
        $this->registerBuyer()->assertSessionDoesntHaveErrors();
        $this->assertNull(User::where('phone', '09111119001')->value('latitude'));
        auth()->logout(); // registration logs the new user in

        $this->registerBuyer(['phone' => '09111119002', 'email' => 'juan9002@example.com', 'latitude' => 14.5995, 'longitude' => 120.9842]) // Manila
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    // ── Checkout ────────────────────────────────────────────────────────

    public function test_checkout_lists_the_barangays_of_the_chosen_town_and_clears_a_mismatch(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->cart($buyer);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->call('proceedToCheckout')
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryMunicipality', 'Carmen')
            ->assertSee('Hinapoyan')
            ->assertDontSee('Tag-anito')
            ->set('deliveryBarangay', 'Hinapoyan')
            ->set('deliveryMunicipality', 'Madrid')
            ->assertSet('deliveryBarangay', '')
            ->assertDispatched('sm-town-changed', town: 'Madrid');
    }

    public function test_an_old_free_text_barangay_is_not_prefilled(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'barangay' => 'Poblacion', 'municipality' => 'Cantilan']);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->assertSet('deliveryMunicipality', 'Cantilan')
            ->assertSet('deliveryBarangay', '');
    }

    public function test_checkout_rejects_a_barangay_that_is_not_in_the_town(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->cart($buyer);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryMunicipality', 'Cantilan')
            ->set('deliveryPurok', 'Purok 1')
            ->set('deliveryBarangay', 'Somewhere Else')
            ->call('checkout')
            ->assertSet('message', __('location.barangay_invalid', ['municipality' => 'Cantilan']));

        $this->assertSame(0, Order::count());
    }

    public function test_the_pin_is_prefilled_from_the_account_and_saved_on_the_delivery_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'barangay' => 'Tapi', 'municipality' => 'Cantilan', 'purok' => 'Purok 2']);
        $buyer->forceFill(['latitude' => 9.3311, 'longitude' => 125.9801])->save();
        $this->cart($buyer);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->assertSet('deliveryLat', 9.3311)
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryLat', 9.3322)->set('deliveryLng', 125.9811)
            ->call('checkout');

        $order = Order::sole();
        $this->assertEqualsWithDelta(9.3322, (float) $order->delivery_latitude, 0.00001);
        $this->assertTrue($order->hasDeliveryPin());
        $this->assertStringEndsWith(rawurlencode('9.3322,125.9811'), $order->deliveryMapsUrl());
    }

    public function test_a_pin_outside_the_service_area_is_dropped_and_pickup_never_stores_one(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'barangay' => 'Tapi', 'municipality' => 'Cantilan', 'purok' => 'Purok 2']);
        $this->cart($buyer);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryLat', 14.5995)->set('deliveryLng', 120.9842)
            ->call('checkout');

        $order = Order::sole();
        $this->assertFalse($order->hasDeliveryPin());
        $this->assertStringContainsString(rawurlencode('Brgy. Tapi'), $order->deliveryMapsUrl(), 'falls back to the address');
    }
}
