<?php

namespace Tests\Feature;

use App\Livewire\RiderDashboard;
use App\Livewire\SellerResubmitDocuments;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * IT-expert feedback: a seller's accreditation documents (DTI certificate,
 * sanitary permit, barangay clearance) are no longer optional, and riders
 * must accept the rider guidelines before they can go online.
 */
class SellerDocsAndRiderGuidelinesTest extends TestCase
{
    use RefreshDatabase;

    private function sellerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Maria Seller', 'phone' => '09111118001', 'email' => 'maria8001@example.com',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            'business_name' => 'Maria Store', 'bio' => 'Selling local goods.',
            'latitude' => 9.26, 'longitude' => 125.96,
            'purok' => 'Purok 5', 'barangay' => 'Quirino (Pob.)', 'municipality' => 'Madrid',
            'id_type' => 'national_id', 'id_number' => '9876-5432-1098',
            'id_document' => UploadedFile::fake()->image('id.jpg'),
            'id_document_back' => UploadedFile::fake()->image('id-back.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'dti_cert' => UploadedFile::fake()->create('dti.pdf', 100, 'application/pdf'),
            'accept_terms' => '1',
            'sanitary_permit' => UploadedFile::fake()->create('sanitary.pdf', 100, 'application/pdf'),
            'barangay_clearance' => UploadedFile::fake()->create('clearance.pdf', 100, 'application/pdf'),
        ], $overrides);
    }

    private function rider(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'offline'], $attributes));
    }

    // ── Seller accreditation documents ──────────────────────────────────

    public function test_seller_registration_requires_all_three_accreditation_documents(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $payload = $this->sellerPayload();
        unset($payload['dti_cert'], $payload['sanitary_permit'], $payload['barangay_clearance']);

        $this->post(route('register.seller.post'), $payload)
            ->assertSessionHasErrors([
                'dti_cert' => 'Palihug i-upload ang imong DTI business registration / certificate.',
                'sanitary_permit', 'barangay_clearance',
            ]);
        $this->assertDatabaseMissing('users', ['phone' => '09111118001']);
    }

    public function test_seller_registration_with_all_documents_stores_them(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->post(route('register.seller.post'), $this->sellerPayload())->assertSessionDoesntHaveErrors();

        $seller = User::where('phone', '09111118001')->firstOrFail()->seller;
        $this->assertNotNull($seller->dti_cert_path);
        $this->assertNotNull($seller->sanitary_permit_path);
        $this->assertNotNull($seller->barangay_clearance_path);
    }

    public function test_the_registration_page_marks_the_documents_as_required(): void
    {
        $html = $this->get(route('register.seller'))->assertOk()->getContent();

        $this->assertStringContainsString(__('auth.required_badge'), $html);
        $this->assertStringNotContainsString(__('auth.optional_badge'), $html);
        $this->assertMatchesRegularExpression('/name="dti_cert"[^>]*required/s', $html);
    }

    public function test_resubmitting_requires_a_document_only_when_none_is_on_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'seller', 'id_type' => 'national_id', 'id_number' => '1234',
            'id_document_path' => 'id-documents/a.jpg', 'id_document_back_path' => 'id-documents/b.jpg', 'selfie_path' => 'selfies/c.jpg',
        ]);
        // An older seller who registered when the documents were optional.
        Seller::create(['user_id' => $user->id, 'business_name' => 'Old Stall', 'rejection_reason' => 'Missing documents',
            'dti_cert_path' => 'sellers/docs/dti.pdf']);

        Livewire::actingAs($user)->test(SellerResubmitDocuments::class)
            ->call('resubmit')
            ->assertHasErrors(['sanitary_permit' => 'required', 'barangay_clearance' => 'required'])
            ->assertHasNoErrors('dti_cert');
    }

    // ── Rider guidelines ────────────────────────────────────────────────

    public function test_a_rider_who_has_not_accepted_the_guidelines_cannot_go_online(): void
    {
        $rider = $this->rider();

        Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->assertSee(__('delivery.guidelines_title'))
            ->assertSee(__('delivery.guideline_helmet'))
            ->assertSee(__('delivery.guidelines_accept'))
            ->call('setAvailability', 'available')
            ->assertDispatched('toast', message: __('delivery.guidelines_accept_first'), type: 'error')
            ->call('setAvailability', 'busy');

        $this->assertSame('offline', $rider->fresh()->rider_status);
    }

    public function test_accepting_the_guidelines_lets_the_rider_go_online(): void
    {
        $rider = $this->rider();

        Livewire::actingAs($rider)->test(RiderDashboard::class)
            ->call('acceptGuidelines')
            ->assertDontSee(__('delivery.guidelines_accept'))
            ->call('setAvailability', 'available');

        $rider->refresh();
        $this->assertNotNull($rider->rider_guidelines_accepted_at);
        $this->assertSame('available', $rider->rider_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'rider.guidelines_accepted']);
    }

    public function test_going_offline_never_needs_the_guidelines_and_acceptance_is_not_mass_assignable(): void
    {
        $rider = $this->rider(['rider_status' => 'busy']);

        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('setAvailability', 'offline');
        $this->assertSame('offline', $rider->fresh()->rider_status);

        $rider->update(['rider_guidelines_accepted_at' => now()]);
        $this->assertNull($rider->fresh()->rider_guidelines_accepted_at);
    }

    public function test_the_migration_takes_online_riders_offline_until_they_accept(): void
    {
        $online = $this->rider(['rider_status' => 'available']);
        $buyer = User::factory()->create(['role' => 'buyer', 'rider_status' => 'available']);

        $migration = require database_path('migrations/2026_10_09_000400_add_rider_guidelines_accepted_at_to_users_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame('offline', $online->fresh()->rider_status);
        $this->assertSame('available', $buyer->fresh()->rider_status, 'non-riders are untouched');
    }
}
