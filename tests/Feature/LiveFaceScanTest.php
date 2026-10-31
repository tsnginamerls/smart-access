<?php

namespace Tests\Feature;

use App\Livewire\AdminIdentityCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * Registration identity checks done in the browser and enforced here:
 *   - the live face scan is the only way to give the selfie (face-scan.js,
 *     rules tested in tests/js/liveness.test.mjs);
 *   - the GCash-style ID details check — the typed ID number and name must
 *     match the ID photo (id-check.js, rules in tests/js/id-match.test.mjs).
 */
class LiveFaceScanTest extends TestCase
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
            ...LiveScan::fields(), 'id_ocr_status' => 'match', 'id_name_status' => 'match',
            ...$extra,
        ];
    }

    private function registered(): User
    {
        return User::where('email', 'liza.s@example.com')->firstOrFail();
    }

    // ── Live face scan ──────────────────────────────────────────────────

    public function test_a_passed_live_scan_and_matching_id_details_are_recorded(): void
    {
        $this->post(route('register.post'), $this->payload())->assertSessionHasNoErrors();
        $user = $this->registered();

        $this->assertSame('passed', $user->liveness_status);
        $this->assertSame('match', $user->id_ocr_status);
        $this->assertSame('match', $user->id_name_status);
        $this->assertSame('registration', $user->id_ocr_source);
        $this->assertNull($user->identityWarning());
    }

    public function test_signing_up_without_the_live_scan_is_refused(): void
    {
        foreach ([[], ['liveness_status' => 'not_done'], ['liveness_status' => 'PASSED!!']] as $override) {
            $payload = $this->payload();
            unset($payload['liveness_status']);
            $this->post(route('register.post'), $payload + $override)->assertSessionHasErrors('liveness_status');
        }
        $this->assertGuest();
    }

    public function test_the_forms_have_the_scan_and_id_check_but_no_selfie_upload_button(): void
    {
        foreach (['register', 'register.seller'] as $route) {
            $html = $this->get(route($route))
                ->assertOk()
                ->assertSee('faceScan({', false)
                ->assertSee('idCheck()', false)
                ->assertSee('name="id_ocr_status"', false)
                ->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=(), payment=(), usb=(), interest-cohort=()')
                ->getContent();

            // The only selfie input is the hidden one the scan fills.
            $this->assertSame(1, preg_match_all('/<input[^>]*name="selfie"[^>]*>/', $html, $m));
            $this->assertStringContainsString('class="hidden"', $m[0][0]);
            $this->assertStringNotContainsString('capture="user"', $m[0][0]);
        }
    }

    // ── ID details check ────────────────────────────────────────────────

    public function test_an_id_number_that_does_not_match_the_id_photo_is_refused(): void
    {
        $this->post(route('register.post'), $this->payload(['id_ocr_status' => 'mismatch']))
            ->assertSessionHasErrors(['id_number' => __('identity.idc_error_mismatch')]);
        $this->assertGuest();
    }

    public function test_an_unreadable_id_photo_needs_the_manual_review_box(): void
    {
        $this->post(route('register.post'), $this->payload(['id_ocr_status' => 'unreadable']))->assertSessionHasErrors('id_ocr_status');
        $this->assertGuest();

        $this->post(route('register.post'), $this->payload(['id_ocr_status' => 'unreadable', 'id_ocr_override' => '1']))->assertSessionHasNoErrors();
        $this->assertStringContainsString('could not be read', $this->registered()->identityWarning());
    }

    public function test_a_name_mismatch_is_kept_for_the_admin(): void
    {
        $this->post(route('register.post'), $this->payload(['id_name_status' => 'mismatch']))->assertSessionHasNoErrors();

        $this->assertStringContainsString('name does not match', $this->registered()->identityWarning());
    }

    public function test_the_id_front_must_be_a_photo_not_a_pdf(): void
    {
        $this->post(route('register.post'), $this->payload(['id_document' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors(['id_document' => __('identity.id_front_image')]);
    }

    public function test_the_admin_re_check_is_saved_and_shown(): void
    {
        $user = $this->buyer(['id_number' => '1111-2222-3333', 'id_document_path' => 'id-documents/a.jpg', 'selfie_path' => 'selfies/a.jpg']);

        Livewire::actingAs($this->admin())->test(AdminIdentityCheck::class, ['userId' => $user->id])
            ->assertSee('Reads automatically when you open this review')
            ->call('saveIdResult', 'mismatch', 'match')
            ->assertSee('ID number does NOT match the ID');

        $user->refresh();
        $this->assertSame('admin', $user->id_ocr_source);
        $this->assertSame('mismatch', $user->id_ocr_status);
        $this->assertStringContainsString('does not match the number on the ID photo', $user->identityWarning());
    }

    public function test_older_accounts_show_that_the_checks_did_not_exist_yet(): void
    {
        $old = $this->buyer();

        $this->assertNull($old->identityWarning());
        Livewire::actingAs($this->admin())->test(AdminIdentityCheck::class, ['userId' => $old->id])
            ->assertSee('registered before the live face scan existed');
    }
}
