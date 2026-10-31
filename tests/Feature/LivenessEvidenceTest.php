<?php

namespace Tests\Feature;

use App\Livewire\AdminIdentityCheck;
use App\Livewire\SellerResubmitDocuments;
use App\Models\Seller;
use App\Models\User;
use App\Services\LivenessEvidence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Evidence from the GCash-style live face scan (face-scan.js): one photo
 * per random step + the browser's summary + the Data Privacy consent,
 * stored privately for the admin's review (LivenessEvidence) and deleted
 * 90 days after the ID is approved or once the account is removed.
 */
class LivenessEvidenceTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function payload(array $extra = []): array
    {
        return [
            'role' => 'buyer', 'name' => 'Liza Soberano', 'phone' => '09170000222', 'email' => 'liza.s@example.com',
            'password' => 'Secret#123', 'password_confirmation' => 'Secret#123',
            'id_type' => 'national_id', 'id_number' => '1111-2222-3333',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'id_document_back' => UploadedFile::fake()->image('back.jpg'),
            'selfie' => UploadedFile::fake()->image('live-selfie.jpg'),
            'purok' => 'Purok 1', 'barangay' => 'Magosilom (Pob.)', 'municipality' => 'Cantilan',
            'id_ocr_status' => 'match', 'id_name_status' => 'match',
            ...LiveScan::fields(),
            ...$extra,
        ];
    }

    private function registered(): User
    {
        return User::where('email', 'liza.s@example.com')->firstOrFail();
    }

    /** A user with two stored step photos. */
    private function withFrames(User $user, array $state = []): User
    {
        Storage::disk('local')->put("selfies/liveness/{$user->id}-a.jpg", 'a');
        Storage::disk('local')->put("selfies/liveness/{$user->id}-b.jpg", 'b');
        $user->forceFill($state + [
            'selfie_liveness_frames' => ["selfies/liveness/{$user->id}-a.jpg", "selfies/liveness/{$user->id}-b.jpg"],
            'selfie_liveness_meta' => ['method' => 'live', 'passed' => ['blink', 'left']],
        ])->save();

        return $user;
    }

    public function test_registration_stores_the_step_photos_privately_with_a_cleaned_summary(): void
    {
        $this->post(route('register.post'), $this->payload([
            'liveness_result' => json_encode([
                'method' => 'live', 'steps' => ['smile', 'right', 'fly'], 'passed' => ['smile', 'right'],
                'step_ms' => ['smile' => 2100, 'right' => 3300, 'hack' => 5], 'total_ms' => 15000,
                'client' => '<script>x</script>Android', 'is_admin' => true,
            ]),
        ]))->assertSessionHasNoErrors();

        $user = $this->registered();
        $this->assertSame('passed', $user->liveness_status);
        $this->assertCount(2, $user->selfie_liveness_frames);
        foreach ($user->selfie_liveness_frames as $path) {
            $this->assertStringStartsWith('selfies/liveness/', $path);
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
        }

        $meta = $user->selfie_liveness_meta;
        $this->assertSame(['smile', 'right'], $meta['steps']);
        $this->assertSame(['smile' => 2100, 'right' => 3300], $meta['step_ms']);
        $this->assertSame('xAndroid', $meta['client']);
        $this->assertArrayNotHasKey('is_admin', $meta);
        $this->assertNotEmpty($meta['consented_at']);
    }

    public function test_the_seller_form_stores_the_scan_too(): void
    {
        $this->post(route('register.seller.post'), [
            'name' => 'Ana Seller', 'phone' => '09170000333', 'email' => 'ana.seller@example.com',
            'password' => 'Secret#123', 'password_confirmation' => 'Secret#123',
            'business_name' => 'Ana Kakanin', 'bio' => 'Kakanin from Cantilan.', 'latitude' => 9.33, 'longitude' => 125.97, 'municipality' => 'Cantilan', 'barangay' => 'Magosilom (Pob.)', 'purok' => 'Purok 2',
            'id_type' => 'national_id', 'id_number' => '5555-6666-7777',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'id_document_back' => UploadedFile::fake()->image('b.jpg'),
            'selfie' => UploadedFile::fake()->image('s.jpg'),
            'dti_cert' => UploadedFile::fake()->create('dti.pdf', 100, 'application/pdf'),
            'sanitary_permit' => UploadedFile::fake()->create('sp.pdf', 100, 'application/pdf'),
            'barangay_clearance' => UploadedFile::fake()->create('bc.pdf', 100, 'application/pdf'),
            'accept_terms' => '1', 'id_ocr_status' => 'match', 'id_name_status' => 'match',
            ...LiveScan::fields(),
        ])->assertSessionHasNoErrors();

        $this->assertCount(2, User::where('email', 'ana.seller@example.com')->first()->selfie_liveness_frames);
    }

    public function test_a_scan_without_its_photos_summary_or_consent_is_refused(): void
    {
        foreach (['liveness_frames', 'liveness_result', 'face_scan_consent'] as $field) {
            $payload = $this->payload();
            unset($payload[$field]);
            $this->post(route('register.post'), $payload)->assertSessionHasErrors($field);
        }
        $this->post(route('register.post'), $this->payload(['face_scan_consent' => '0']))->assertSessionHasErrors('face_scan_consent');
        $this->post(route('register.post'), $this->payload(['liveness_result' => '{not json']))->assertSessionHasErrors('liveness_result');
        $this->assertSame(0, User::count());
    }

    public function test_step_photos_must_be_small_jpegs_and_at_most_three(): void
    {
        $cases = [
            ['liveness_frames' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')]],
            ['liveness_frames' => [UploadedFile::fake()->image('a.jpg')->size(3000), UploadedFile::fake()->image('b.jpg')]],
            ['liveness_frames' => [UploadedFile::fake()->create('a.jpg', 10, 'text/plain'), UploadedFile::fake()->image('b.jpg')]],
            ['liveness_frames' => array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 4))],
            ['liveness_frames' => [UploadedFile::fake()->image('only-one.jpg')]],
        ];
        foreach ($cases as $override) {
            $this->post(route('register.post'), $this->payload($override))->assertSessionHasErrors();
        }
        $this->assertSame(0, User::count());
    }

    public function test_the_evidence_columns_cannot_be_mass_assigned(): void
    {
        $user = $this->buyer();
        $user->fill(['selfie_liveness_frames' => ['../../.env'], 'selfie_liveness_meta' => ['method' => 'live']])->save();

        $user->refresh();
        $this->assertNull($user->selfie_liveness_frames);
        $this->assertNull($user->selfie_liveness_meta);
    }

    public function test_only_admins_can_open_a_step_photo(): void
    {
        $user = $this->withFrames($this->buyer());
        $url = route('admin.users.liveness-frame', [$user, 0]);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->buyer())->get($url)->assertForbidden();
        $this->actingAs($this->seller()->user)->get($url)->assertForbidden();
        $this->actingAs($this->admin())->get($url)->assertOk();
        $this->actingAs($this->admin())->get(route('admin.users.liveness-frame', [$user, 5]))->assertNotFound();
    }

    public function test_the_admin_review_shows_the_steps_photos_and_reminder(): void
    {
        $user = $this->withFrames($this->buyer(['id_document_path' => 'id-documents/a.jpg', 'selfie_path' => 'selfies/a.jpg']), [
            'liveness_status' => 'passed', 'liveness_checked_at' => now(),
        ]);

        Livewire::actingAs($this->admin())->test(AdminIdentityCheck::class, ['userId' => $user->id])
            ->assertSee('Live face scan passed')
            ->assertSee('did: blink, turn left (random)')
            ->assertSee('Photos taken during the scan')
            ->assertSee(route('admin.users.liveness-frame', [$user, 1]))
            ->assertSee('Compare the face with the ID photo before approving.');
    }

    public function test_step_photos_are_deleted_90_days_after_approval_or_once_the_account_is_removed(): void
    {
        $oldApproved = $this->withFrames($this->buyer(), ['id_verification_status' => 'verified', 'id_verified_at' => now()->subDays(91)]);
        $newApproved = $this->withFrames($this->buyer(), ['id_verification_status' => 'verified', 'id_verified_at' => now()->subDays(10)]);
        $pending = $this->withFrames($this->buyer(), ['id_verification_status' => 'pending']);
        $removed = $this->withFrames($this->buyer(), ['id_verification_status' => 'pending']);
        $removed->delete();

        $this->artisan('identity:purge-liveness-frames')->assertSuccessful();

        foreach ([$oldApproved, $removed] as $user) {
            $user = User::withTrashed()->find($user->id);
            $this->assertNull($user->selfie_liveness_frames);
            $this->assertNotEmpty($user->selfie_liveness_meta['frames_deleted_at']);
            Storage::disk('local')->assertMissing("selfies/liveness/{$user->id}-a.jpg");
        }
        foreach ([$newApproved, $pending] as $user) {
            $this->assertCount(2, $user->fresh()->selfie_liveness_frames);
            Storage::disk('local')->assertExists("selfies/liveness/{$user->id}-a.jpg");
        }
    }

    public function test_a_resubmitted_selfie_needs_the_scan_photos(): void
    {
        $user = $this->buyer(['role' => 'seller', 'id_type' => 'national_id', 'id_number' => '1234-5678',
            'id_document_path' => 'id-documents/a.jpg', 'id_document_back_path' => 'id-documents/b.jpg', 'selfie_path' => 'selfies/c.jpg']);
        $user->forceFill(['id_verification_status' => 'rejected'])->save();
        Seller::create(['user_id' => $user->id, 'business_name' => 'Stall', 'rejection_reason' => 'Blurry selfie',
            'dti_cert_path' => 'd.pdf', 'sanitary_permit_path' => 's.pdf', 'barangay_clearance_path' => 'b.pdf']);

        Livewire::actingAs($user)->test(SellerResubmitDocuments::class)
            ->set('selfie', UploadedFile::fake()->image('new.jpg'))
            ->call('resubmit')
            ->assertHasErrors(['liveness_frames', 'liveness_result', 'face_scan_consent']);

        $this->assertSame('selfies/c.jpg', $user->fresh()->selfie_path);
    }

    public function test_sanitize_ignores_garbage(): void
    {
        $this->assertSame([], LivenessEvidence::sanitize('not json'));
        $this->assertSame([], LivenessEvidence::sanitize(json_encode('a string')));
        $this->assertSame(['method' => 'live'], LivenessEvidence::sanitize(json_encode(['method' => 'live', 'steps' => 'blink;drop'])));
    }
}
