<?php

namespace Tests\Feature;

use App\Livewire\AdminRiders;
use App\Livewire\SellerProfileForm;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Extras layered onto the existing rider/delivery simulation: municipality
 * on sellers and riders (for auto-suggest), rider availability status, and
 * the dedicated admin Riders tab. See RiderDeliverySimulationTest for the
 * original pickup/delivery/OTP/stage-advance coverage — this file only
 * covers what's new here.
 */
class RiderDeliveryExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_seller_can_set_their_municipality_from_the_profile_form(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);

        Livewire::actingAs($sellerUser)
            ->test(SellerProfileForm::class)
            ->set('name', $sellerUser->name)
            ->set('municipality', 'Cantilan')
            ->call('save');

        $this->assertSame('Cantilan', $seller->fresh()->municipality);
    }

    /**
     * Regression test: the phone field had no uniqueness validation while
     * email did, even though users.phone has a DB-level unique constraint —
     * saving a phone number already taken by another account threw an
     * uncaught QueryException (500) instead of a normal validation error.
     */
    public function test_saving_a_phone_number_already_used_by_another_account_is_rejected_cleanly(): void
    {
        User::factory()->create(['phone' => '09171234567']);

        $sellerUser = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);

        Livewire::actingAs($sellerUser)
            ->test(SellerProfileForm::class)
            ->set('name', $sellerUser->name)
            ->set('phone', '09171234567')
            ->call('save')
            ->assertHasErrors('phone');

        $this->assertNotSame('09171234567', $sellerUser->fresh()->phone);
    }

    public function test_keeping_your_own_existing_phone_number_still_saves_fine(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller', 'phone' => '09171234567']);
        Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);

        Livewire::actingAs($sellerUser)
            ->test(SellerProfileForm::class)
            ->set('name', 'Updated Name')
            ->set('phone', '09171234567')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Updated Name', $sellerUser->fresh()->name);
    }

    public function test_an_invalid_municipality_is_rejected(): void
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);

        Livewire::actingAs($sellerUser)
            ->test(SellerProfileForm::class)
            ->set('name', $sellerUser->name)
            ->set('municipality', 'Not A Real Town')
            ->call('save')
            ->assertHasErrors('municipality');

        $this->assertNull($seller->fresh()->municipality);
    }

    public function test_admin_can_edit_a_riders_municipality(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->call('editMunicipality', $rider->id)
            ->set('editingMunicipality', 'Madrid')
            ->call('saveMunicipality');

        $this->assertSame('Madrid', $rider->fresh()->municipality);
    }

    public function test_admin_riders_tab_only_lists_is_rider_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'name' => 'Rider One']);
        User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'name' => 'Plain Buyer']);

        $component = Livewire::actingAs($admin)->test(AdminRiders::class);

        $riders = $component->viewData('riders');
        $this->assertCount(1, $riders);
        $this->assertSame($rider->id, $riders->first()->id);
    }

    public function test_municipality_filter_narrows_the_rider_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'municipality' => 'Carmen']);
        User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'municipality' => 'Lanuza']);

        $component = Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->set('municipalityFilter', 'Carmen');

        $riders = $component->viewData('riders');
        $this->assertCount(1, $riders);
        $this->assertSame('Carmen', $riders->first()->municipality);
    }

    public function test_toggling_rider_status_from_the_admin_tab_logs_an_audit_entry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        Livewire::actingAs($admin)
            ->test(AdminRiders::class)
            ->call('toggleRider', $rider->id);

        $this->assertFalse($rider->fresh()->is_rider);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.rider_disabled']);
    }

    public function test_a_non_admin_cannot_access_the_riders_tab(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        Livewire::actingAs($seller)->test(AdminRiders::class);

        // Livewire components don't enforce route middleware on their own —
        // this documents that /admin/riders itself is gated, not this class.
        $this->get('/admin/riders')->assertForbidden();
    }

    // ---- Rider live-location page ----

    public function test_a_rider_can_view_their_live_location_page(): void
    {
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true]);

        $this->actingAs($rider)
            ->get('/rider/location')
            ->assertOk()
            ->assertSeeText('My Live Location');
    }

    public function test_a_non_rider_cannot_view_the_live_location_page(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'is_rider' => false]);

        $this->actingAs($buyer)->get('/rider/location')->assertForbidden();
    }

    public function test_a_guest_is_redirected_to_login_for_the_live_location_page(): void
    {
        $this->get('/rider/location')->assertRedirect('/login');
    }

    // ---- Riders are admin-managed only (no public rider signup) ----

    public function test_a_rider_logging_in_lands_on_the_rider_dashboard(): void
    {
        // Rider accounts are dedicated, delivery-only logins the admin
        // creates (AdminRiders::createRider()) — their one dashboard is the
        // rider one; buyer pages bounce them back (NotRiderMiddleware).
        $rider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'phone' => '09221110013', 'password' => 'password123']);

        // Password first, then the 6-digit code emailed to the rider.
        $this->post(route('login.post'), ['login' => $rider->phone, 'password' => 'password123'])
            ->assertRedirect(route('rider-code.form'));
        $code = \App\Models\AdminTwoFactorCode::where('user_id', $rider->id)->latest('id')->value('code');

        $this->post(route('rider-code.verify'), ['code' => $code])->assertRedirect(route('rider.dashboard'));
    }

    public function test_rider_documents_are_admin_only(): void
    {
        Storage::fake('local');

        $rider = User::factory()->create([
            'role' => 'buyer',
            'drivers_license_path' => 'rider-documents/license.jpg',
            'vehicle_or_cr_path'   => 'rider-documents/or_cr.jpg',
        ]);
        Storage::disk('local')->put('rider-documents/license.jpg', 'fake-bytes');
        Storage::disk('local')->put('rider-documents/or_cr.jpg', 'fake-bytes');

        $licenseUrl = route('admin.users.rider-document', [$rider, 'license']);
        $orCrUrl    = route('admin.users.rider-document', [$rider, 'or_cr']);

        $this->get($licenseUrl)->assertRedirect(route('login'));

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->get($licenseUrl)->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get($licenseUrl)->assertOk();
        $this->actingAs($admin)->get($orCrUrl)->assertOk();
    }
}
