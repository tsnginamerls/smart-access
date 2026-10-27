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
use Tests\TestCase;

/**
 * Live face scan at registration (face-scan.js + liveness.js — the liveness
 * rules themselves are tested in tests/js/liveness.test.mjs): the result is
 * stored and shown to the admin, and the site may use the camera.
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

    private function register(array $extra): User
    {
        $this->post(route('register.post'), [
            'role' => 'buyer', 'name' => 'Liza Soberano', 'phone' => '09170000222', 'email' => 'liza.s@example.com',
            'password' => 'Secret#123', 'password_confirmation' => 'Secret#123',
            'id_type' => 'national_id', 'id_number' => '1111-2222-3333',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'id_document_back' => UploadedFile::fake()->image('back.jpg'),
            'selfie' => UploadedFile::fake()->image('live-selfie.jpg'),
            'purok' => 'Purok 1', 'barangay' => 'Magosilom (Pob.)', 'municipality' => 'Cantilan',
            ...$extra,
        ])->assertSessionHasNoErrors();

        return User::where('email', 'liza.s@example.com')->firstOrFail();
    }

    public function test_a_passed_live_scan_is_recorded(): void
    {
        $user = $this->register(['liveness_status' => 'passed']);

        $this->assertSame('passed', $user->liveness_status);
        $this->assertNotNull($user->liveness_checked_at);
        $this->assertNull($user->identityWarning());
    }

    public function test_an_uploaded_selfie_is_recorded_as_no_live_scan_and_the_admin_is_warned(): void
    {
        $user = $this->register(['liveness_status' => 'not_done']);
        $this->assertSame('not_done', $user->liveness_status);
        $this->assertStringContainsString('no live face scan', $user->identityWarning());

        Livewire::actingAs($this->admin())->test(AdminIdentityCheck::class, ['userId' => $user->id])
            ->assertSee('No live face scan');
    }

    public function test_any_other_value_never_counts_as_passed(): void
    {
        $this->assertSame('not_done', $this->register(['liveness_status' => 'PASSED!!'])->liveness_status);
    }

    public function test_the_registration_forms_offer_the_scan_and_the_camera_is_allowed(): void
    {
        foreach (['register', 'register.seller'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('faceScan()', false)
                ->assertSee('name="liveness_status"', false)
                ->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=(), payment=(), usb=(), interest-cohort=()');
        }
    }

    public function test_older_accounts_show_that_the_scan_did_not_exist_yet(): void
    {
        $old = $this->buyer();

        $this->assertNull($old->identityWarning());
        Livewire::actingAs($this->admin())->test(AdminIdentityCheck::class, ['userId' => $old->id])
            ->assertSee('registered before the live face scan existed');
    }
}
