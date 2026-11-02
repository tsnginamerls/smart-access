<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Livewire\SellerProfileForm;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Support\AddressFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * Structured delivery-address fields (purok/street/barangay/municipality/
 * landmark, province fixed) on buyer/seller registration, and the
 * TikTok-Shop-style checkout address block. See RiderDeliverySimulationTest
 * for the general delivery-vs-pickup checkout coverage — this file is just
 * the address structure itself.
 */
class StructuredAddressTest extends TestCase
{
    use RefreshDatabase;

    // ---- AddressFormatter ----

    public function test_composes_a_full_address_with_every_field(): void
    {
        $address = AddressFormatter::compose('Purok 3', 'Rizal St.', 'Poblacion', 'Cantilan', 'tapad sa may billiaran');

        $this->assertSame(
            'Purok 3, Rizal St., Brgy. Poblacion, Cantilan, Surigao del Sur (tapad sa may billiaran)',
            $address
        );
    }

    public function test_composes_correctly_with_optional_fields_omitted(): void
    {
        $address = AddressFormatter::compose('Purok 3', null, 'Poblacion', 'Cantilan', null);

        $this->assertSame('Purok 3, Brgy. Poblacion, Cantilan, Surigao del Sur', $address);
    }

    public function test_returns_null_when_nothing_is_set(): void
    {
        $this->assertNull(AddressFormatter::compose(null, null, null, null, null));
    }

    // ---- Buyer registration ----

    public function test_buyer_registration_requires_purok_barangay_and_municipality(): void
    {
        $response = $this->post(route('register.post'), [
            'name'                  => 'Juan Buyer',
            'phone'                 => '09111110010',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'buyer',
            'id_type'               => 'national_id',
            'id_number'             => '1234-5678-9012',
            'id_document'           => UploadedFile::fake()->image('id.jpg'),
            'id_document_back'      => UploadedFile::fake()->image('id-back.jpg'),
            'selfie'                => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
        ]);

        $response->assertSessionHasErrors(['purok', 'barangay', 'municipality']);
    }

    public function test_buyer_registration_rejects_a_municipality_outside_the_service_area(): void
    {
        $response = $this->post(route('register.post'), [
            'name'                  => 'Juan Buyer',
            'phone'                 => '09111110011',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'buyer',
            'id_type'               => 'national_id',
            'id_number'             => '1234-5678-9012',
            'id_document'           => UploadedFile::fake()->image('id.jpg'),
            'id_document_back'      => UploadedFile::fake()->image('id-back.jpg'),
            'selfie'                => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'purok'                 => 'Purok 1',
            'barangay'              => 'Somewhere',
            'municipality'          => 'Manila',
        ]);

        $response->assertSessionHasErrors('municipality');
    }

    // ---- Seller registration ----

    public function test_seller_registration_stores_structured_address_and_composes_the_legacy_address_column(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->post(route('register.seller.post'), [
            'name'                  => 'Maria Seller',
            'phone'                 => '09111110020',
            'email'                 => 'maria0020@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name'         => 'Maria Store',
            'bio'                   => 'Selling local goods.',
            'latitude'              => 9.23,
            'longitude'             => 125.97,
            'purok'                 => 'Purok 5',
            'street'                => 'Mabini St.',
            'barangay'              => 'Quirino (Pob.)',
            'municipality'          => 'Madrid',
            'landmark'              => 'near the covered court',
            'id_type'               => 'national_id',
            'id_number'             => '9876-5432-1098',
            'id_document'           => UploadedFile::fake()->image('id.jpg'),
            'id_document_back'      => UploadedFile::fake()->image('id-back.jpg'),
            'selfie'                => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'dti_cert'              => UploadedFile::fake()->create('dti.pdf', 100, 'application/pdf'),
            'accept_terms' => '1',
            'sanitary_permit'       => UploadedFile::fake()->create('sanitary.pdf', 100, 'application/pdf'),
            'barangay_clearance'    => UploadedFile::fake()->create('clearance.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionDoesntHaveErrors();

        $user = User::where('phone', '09111110020')->firstOrFail();
        $seller = $user->seller;

        $this->assertSame('Purok 5', $seller->purok);
        $this->assertSame('Quirino (Pob.)', $seller->barangay);
        $this->assertSame('Madrid', $seller->municipality);
        $this->assertSame(
            'Purok 5, Mabini St., Brgy. Quirino (Pob.), Madrid, Surigao del Sur (near the covered court)',
            $seller->address,
            'the legacy address column should auto-compose from the structured fields'
        );
    }

    public function test_updating_a_sellers_structured_address_keeps_the_legacy_address_column_in_sync(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Co', 'address' => 'old free-text address']);

        Livewire::actingAs($sellerUser)
            ->test(SellerProfileForm::class)
            ->set('name', $sellerUser->name)
            ->set('municipality', 'Carmen')
            ->call('save');

        // SellerProfileForm doesn't (yet) expose purok/street/barangay/landmark
        // inputs — this documents that a municipality-only update still
        // re-composes address using whatever structured fields exist, so it
        // doesn't need every field present to trigger the sync.
        $seller->refresh();
        $this->assertStringContainsString('Carmen', $seller->address);
    }

    // ---- Checkout pre-fill ----

    public function test_checkout_prefills_the_delivery_address_from_the_buyers_saved_one(): void
    {
        $buyer = User::factory()->create([
            'role' => 'buyer', 'purok' => 'Purok 7', 'street' => 'Luna St.',
            'barangay' => 'Sibahay', 'municipality' => 'Lanuza', 'landmark' => 'beside the chapel',
        ]);

        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->assertSet('deliveryPurok', 'Purok 7')
            ->assertSet('deliveryStreet', 'Luna St.')
            ->assertSet('deliveryBarangay', 'Sibahay')
            ->assertSet('deliveryMunicipality', 'Lanuza')
            ->assertSet('deliveryLandmark', 'beside the chapel');
    }

    public function test_checkout_pickup_flow_is_unaffected_by_buyers_saved_delivery_address(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'purok' => 'Purok 1', 'barangay' => 'X', 'municipality' => 'Carmen']);
        $category = Category::create(['name_en' => 'Test', 'slug' => 'test-' . uniqid(), 'active' => true]);
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'P', 'price' => 50, 'stock' => 5, 'active' => true]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        // A buyer with a saved delivery address who just picks up in person
        // shouldn't have their saved address leak into the order at all.
        Livewire::actingAs($buyer)
            ->test(BuyerCart::class)
            ->set('selectedItemIds', [CartItem::first()->id])
            ->set('fulfillmentMethod', 'pickup')
            ->call('checkout');

        $order = \App\Models\Order::where('buyer_id', $buyer->id)->first();
        $this->assertNull($order->delivery_address);
    }
}
