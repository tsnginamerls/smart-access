<?php

namespace Tests\Feature;

use App\Livewire\AccountDetailsForm;
use App\Livewire\BuyerAddressForm;
use App\Livewire\BuyerCart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Every account can edit its own details: admins and riders through
 * "My account" (AccountDetailsForm), buyers their address (BuyerAddressForm)
 * next to the existing BuyerProfileForm; sellers keep SellerProfileForm.
 */
class AccountDetailsTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    private function rider(array $attributes = []): User
    {
        $rider = User::factory()->create(['role' => 'buyer', 'email' => 'rider.one@example.com', 'phone' => '09170000001'] + $attributes);
        $rider->forceFill(['is_rider' => true, 'vehicle_type' => 'motorcycle', 'rider_guidelines_accepted_at' => now()])->save();

        return $rider;
    }

    public function test_an_admin_edits_their_own_details_and_it_is_audit_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.settings'))->assertOk()->assertSee('data-account-details', false)->assertSee('My account');

        Livewire::actingAs($admin)->test(AccountDetailsForm::class)
            ->set('name', '  Maria   Lopez ')
            ->set('email', 'maria.lopez@example.com')
            ->set('phone', '+63 917-555 1234')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $admin->refresh();
        $this->assertSame('Maria Lopez', $admin->name);
        $this->assertSame('maria.lopez@example.com', $admin->email);
        $this->assertSame('09175551234', $admin->phone);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.profile_updated', 'user_id' => $admin->id]);
    }

    public function test_invalid_or_taken_details_are_refused(): void
    {
        $admin = $this->admin();
        $this->buyer(['phone' => '+639181112222', 'email' => 'taken@example.com']);

        $form = Livewire::actingAs($admin)->test(AccountDetailsForm::class);
        $form->set('name', '1234')->call('save')->assertHasErrors('name');
        $form->set('name', 'Admin')->set('phone', '12345')->call('save')->assertHasErrors('phone');
        // The same number typed in another format is still someone else's.
        $form->set('phone', '0918 111 2222')->call('save')->assertHasErrors('phone');
        $form->set('phone', '09170009999')->set('email', 'taken@example.com')->call('save')->assertHasErrors('email');
        $form->set('email', '')->call('save')->assertHasErrors('email');
    }

    public function test_a_rider_edits_details_and_vehicle_on_the_dashboard(): void
    {
        Storage::fake(config('filesystems.public_disk'));
        $rider = $this->rider();

        $this->actingAs($rider)->get(route('rider.dashboard'))->assertOk()->assertSee('data-account-details', false);

        Livewire::actingAs($rider)->test(AccountDetailsForm::class)
            ->set('vehicleType', 'tricycle')
            ->set('photo', UploadedFile::fake()->image('me.jpg', 200, 200))
            ->call('save')
            ->assertHasNoErrors();

        $rider->refresh();
        $this->assertSame('tricycle', $rider->vehicle_type);
        $this->assertNotNull($rider->avatar);
        Storage::disk(config('filesystems.public_disk'))->assertExists($rider->avatar);

        Livewire::actingAs($rider)->test(AccountDetailsForm::class)->set('vehicleType', 'jeep')->call('save')->assertHasErrors('vehicleType');

        Livewire::actingAs($rider)->test(AccountDetailsForm::class)->call('removePhoto');
        $this->assertNull($rider->fresh()->avatar);
    }

    public function test_buyers_and_sellers_keep_their_own_forms(): void
    {
        Livewire::actingAs($this->buyer())->test(AccountDetailsForm::class)->assertForbidden();
        Livewire::actingAs($this->seller()->user)->test(AccountDetailsForm::class)->assertForbidden();
        // The address card is a buyer's only; anyone else can't save one.
        Livewire::actingAs($this->rider())->test(BuyerAddressForm::class)->assertDontSee('data-buyer-address', false)
            ->set('municipality', 'Carrascal')->set('barangay', 'Adlay')->call('save')->assertForbidden();
    }

    public function test_a_buyer_saves_their_address_and_checkout_starts_from_it(): void
    {
        $buyer = $this->buyer();

        $this->actingAs($buyer)->get(route('buyer.settings'))->assertOk()->assertSee('data-buyer-address', false);

        Livewire::actingAs($buyer)->test(BuyerAddressForm::class)
            ->set('municipality', 'Carrascal')
            ->set('barangay', 'Adlay')
            ->set('purok', 'Purok 3')
            ->set('landmark', 'Near the chapel')
            ->set('lat', 9.37)->set('lng', 125.95)
            ->call('save')
            ->assertHasNoErrors();

        $buyer->refresh();
        $this->assertSame(['Carrascal', 'Adlay', 'Purok 3', 'Near the chapel'], [$buyer->municipality, $buyer->barangay, $buyer->purok, $buyer->landmark]);
        $this->assertEqualsWithDelta(9.37, (float) $buyer->latitude, 0.0001);

        $cart = Livewire::actingAs($buyer)->test(BuyerCart::class);
        $this->assertSame('Carrascal', $cart->get('deliveryMunicipality'));
        $this->assertSame('Adlay', $cart->get('deliveryBarangay'));
        $this->assertSame('Purok 3', $cart->get('deliveryPurok'));
    }

    public function test_the_address_must_be_a_real_barangay_of_the_town_and_the_pin_inside_the_area(): void
    {
        $buyer = $this->buyer();

        // Changing the town clears a barangay that isn't in it.
        Livewire::actingAs($buyer)->test(BuyerAddressForm::class)
            ->set('municipality', 'Carrascal')->set('barangay', 'Adlay')
            ->set('municipality', 'Lanuza')
            ->assertSet('barangay', '')
            ->set('barangay', 'Adlay')->call('save')->assertHasErrors('barangay');

        Livewire::actingAs($buyer)->test(BuyerAddressForm::class)
            ->set('municipality', 'Carrascal')->set('barangay', 'Adlay')
            ->set('lat', 14.6)->set('lng', 121.0)
            ->call('save')->assertHasErrors(['lat', 'lng']);

        Livewire::actingAs($buyer)->test(BuyerAddressForm::class)->call('save')->assertHasErrors(['municipality', 'barangay']);
    }
}
