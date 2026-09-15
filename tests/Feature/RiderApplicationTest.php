<?php

namespace Tests\Feature;

use App\Livewire\AdminRiders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Self-service rider application: /register/rider creates a pending
 * account (is_rider stays false until an admin approves it — see
 * AdminRiders::approveApplication), admin reviews it the same way seller
 * applications are reviewed, and login is gated on the outcome. Additive to
 * the existing admin "Make Rider" toggle, which is untouched by any of this
 * (it never sets rider_application_status, so accounts made that way keep
 * behaving exactly as before).
 */
class RiderApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function validRiderPayload(array $overrides = []): array
    {
        Storage::fake('local');

        return array_merge([
            'name'                  => 'Pedro Rider',
            'phone'                 => '09221110001',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'municipality'          => 'Cantilan',
            'vehicle_type'          => 'motorcycle',
            'id_type'               => 'national_id',
            'id_number'             => '1234-5678-9012',
            'id_document'           => UploadedFile::fake()->image('id.jpg'),
            'drivers_license'       => UploadedFile::fake()->image('license.jpg'),
            'vehicle_or_cr'         => UploadedFile::fake()->image('or_cr.jpg'),
        ], $overrides);
    }

    // ---- Registration ----

    public function test_a_rider_can_apply_and_starts_as_pending_not_a_rider_yet(): void
    {
        $response = $this->post(route('register.rider.post'), $this->validRiderPayload());

        $response->assertSessionDoesntHaveErrors();

        $user = User::where('phone', '09221110001')->firstOrFail();
        $this->assertSame('buyer', $user->role);
        $this->assertFalse($user->is_rider); // not a real rider until approved
        $this->assertSame('pending_review', $user->rider_application_status);
        $this->assertSame('Cantilan', $user->municipality);
        $this->assertSame('motorcycle', $user->vehicle_type);
        $this->assertSame('pending', $user->id_verification_status);
        $this->assertNotNull($user->id_document_path);
        $this->assertNotNull($user->drivers_license_path);
        $this->assertNotNull($user->vehicle_or_cr_path);

        Storage::disk('local')->assertExists($user->id_document_path);
        Storage::disk('local')->assertExists($user->drivers_license_path);
        Storage::disk('local')->assertExists($user->vehicle_or_cr_path);
    }

    public function test_rider_application_requires_all_three_documents(): void
    {
        $payload = $this->validRiderPayload();
        unset($payload['drivers_license']);

        $response = $this->post(route('register.rider.post'), $payload);

        $response->assertSessionHasErrors(['drivers_license']);
        $this->assertDatabaseMissing('users', ['phone' => '09221110001']);
    }

    public function test_rider_application_requires_municipality_and_vehicle_type(): void
    {
        $payload = $this->validRiderPayload(['municipality' => '', 'vehicle_type' => '']);

        $response = $this->post(route('register.rider.post'), $payload);

        $response->assertSessionHasErrors(['municipality', 'vehicle_type']);
    }

    // ---- Login gating ----

    public function test_a_pending_applicant_is_redirected_to_the_application_status_page_on_login(): void
    {
        $user = User::factory()->create([
            'role' => 'buyer', 'is_rider' => false, 'phone' => '09221110010',
            'rider_application_status' => 'pending_review',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.post'), ['login' => $user->phone, 'password' => 'password123']);

        $response->assertRedirect(route('rider.application-status'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_rejected_applicant_is_redirected_to_the_application_status_page_on_login(): void
    {
        $user = User::factory()->create([
            'role' => 'buyer', 'is_rider' => false, 'phone' => '09221110011',
            'rider_application_status' => 'rejected',
            'rider_application_rejection_reason' => 'Blurry ID photo.',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.post'), ['login' => $user->phone, 'password' => 'password123']);

        $response->assertRedirect(route('rider.application-status'));
    }

    public function test_an_approved_rider_lands_on_the_rider_dashboard_on_login(): void
    {
        $user = User::factory()->create([
            'role' => 'buyer', 'is_rider' => true, 'phone' => '09221110012',
            'rider_application_status' => 'active',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.post'), ['login' => $user->phone, 'password' => 'password123']);

        $response->assertRedirect(route('rider.dashboard'));
    }

    public function test_an_admin_toggled_rider_still_lands_on_the_buyer_dashboard_as_before(): void
    {
        // rider_application_status stays null for this path — the existing
        // "Make Rider" shortcut never touches it. Confirms this feature
        // didn't change behavior for accounts made that way.
        $user = User::factory()->create([
            'role' => 'buyer', 'is_rider' => true, 'phone' => '09221110013',
            'rider_application_status' => null,
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.post'), ['login' => $user->phone, 'password' => 'password123']);

        $response->assertRedirect(route('buyer.dashboard'));
    }

    public function test_a_pending_applicant_still_cannot_reach_the_rider_dashboard_directly(): void
    {
        $user = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'pending_review']);

        $this->actingAs($user)->get(route('rider.dashboard'))->assertForbidden();
    }

    // ---- Admin review ----

    public function test_admin_can_approve_a_pending_application(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'pending_review']);

        Livewire::actingAs($admin)->test(AdminRiders::class)->call('approveApplication', $applicant->id);

        $applicant->refresh();
        $this->assertTrue($applicant->is_rider);
        $this->assertSame('active', $applicant->rider_application_status);
        $this->assertSame($admin->id, $applicant->rider_application_reviewed_by);
        $this->assertNotNull($applicant->rider_application_reviewed_at);
    }

    public function test_admin_can_reject_a_pending_application_with_a_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'pending_review']);

        Livewire::actingAs($admin)->test(AdminRiders::class)
            ->call('openRejectForm', $applicant->id)
            ->set('rejectionReason', 'Vehicle OR/CR photo is unreadable.')
            ->call('submitRejection');

        $applicant->refresh();
        $this->assertFalse($applicant->is_rider);
        $this->assertSame('rejected', $applicant->rider_application_status);
        $this->assertSame('Vehicle OR/CR photo is unreadable.', $applicant->rider_application_rejection_reason);
    }

    public function test_rejecting_requires_a_reason_of_at_least_ten_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $applicant = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'pending_review']);

        Livewire::actingAs($admin)->test(AdminRiders::class)
            ->call('openRejectForm', $applicant->id)
            ->set('rejectionReason', 'too short')
            ->call('submitRejection')
            ->assertHasErrors('rejectionReason');

        $this->assertSame('pending_review', $applicant->fresh()->rider_application_status);
    }

    public function test_a_non_admin_cannot_approve_applications(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $applicant = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'pending_review']);

        $this->actingAs($seller)->get(route('admin.riders'))->assertForbidden();
    }

    // ---- Findable-rider regression (approved-only pool) ----

    public function test_pending_and_rejected_applicants_never_appear_in_the_active_rider_pool(): void
    {
        $pending = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'pending_review']);
        $rejected = User::factory()->create(['role' => 'buyer', 'is_rider' => false, 'rider_application_status' => 'rejected']);
        $active = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_application_status' => 'active', 'rider_status' => 'available']);

        $availableRiderIds = User::where('is_rider', true)->where('rider_status', 'available')->pluck('id');

        $this->assertFalse($availableRiderIds->contains($pending->id));
        $this->assertFalse($availableRiderIds->contains($rejected->id));
        $this->assertTrue($availableRiderIds->contains($active->id));
    }

    // ---- Document access control ----

    public function test_rider_documents_are_admin_only(): void
    {
        Storage::fake('local');

        $applicant = User::factory()->create([
            'role' => 'buyer',
            'drivers_license_path' => 'rider-documents/license.jpg',
            'vehicle_or_cr_path'   => 'rider-documents/or_cr.jpg',
        ]);
        Storage::disk('local')->put('rider-documents/license.jpg', 'fake-bytes');
        Storage::disk('local')->put('rider-documents/or_cr.jpg', 'fake-bytes');

        $licenseUrl = route('admin.users.rider-document', [$applicant, 'license']);
        $orCrUrl    = route('admin.users.rider-document', [$applicant, 'or_cr']);

        $this->get($licenseUrl)->assertRedirect(route('login'));

        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->get($licenseUrl)->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get($licenseUrl)->assertOk();
        $this->actingAs($admin)->get($orCrUrl)->assertOk();
    }
}
