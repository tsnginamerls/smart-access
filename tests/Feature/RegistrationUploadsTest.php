<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RegistrationUploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * Registration that doesn't make people start over: photos kept after an
 * error (RegistrationUploads), phone numbers accepted however they're typed,
 * a clear message when the files are too big, and a rate limit that doesn't
 * refuse people who share a network.
 */
class RegistrationUploadsTest extends TestCase
{
    use RefreshDatabase;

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
            'id_document' => UploadedFile::fake()->image('my-id.jpg'), 'id_document_back' => UploadedFile::fake()->image('back.jpg'),
            'selfie' => UploadedFile::fake()->image('live-selfie.jpg'),
            'purok' => 'Purok 1', 'barangay' => 'Magosilom (Pob.)', 'municipality' => 'Cantilan',
            'id_ocr_status' => 'match', 'id_name_status' => 'match',
            ...LiveScan::fields(),
            ...$extra,
        ];
    }

    public function test_a_failed_registration_keeps_the_photos_for_this_browser_only(): void
    {
        // A typo: the passwords don't match.
        $this->from(route('register'))->post(route('register.post'), $this->payload(['password_confirmation' => 'Other#123']))
            ->assertRedirect(route('register'))->assertSessionHasErrors('password');

        $page = $this->get(route('register'))->assertOk()->assertSee('window.smRegistrationRestore', false)->assertSee('data-restored-note', false);

        $kept = RegistrationUploads::forPage(request(), 'buyer');
        $this->assertSame(['id_document', 'id_document_back', 'selfie', 'liveness_frames'], array_keys($kept));
        $this->assertSame('my-id.jpg', $kept['id_document'][0]['name']);
        $this->assertCount(2, $kept['liveness_frames']);
        $this->assertJson(RegistrationUploads::livenessResult(request(), 'buyer'));

        // The same browser can load it back…
        $this->get(route('register.saved-upload', ['form' => 'buyer', 'field' => 'id_document']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('register.saved-upload', ['form' => 'buyer', 'field' => 'liveness_frames', 'index' => 1]))->assertOk();
        $this->get(route('register.saved-upload', ['form' => 'seller', 'field' => 'id_document']))->assertNotFound();

        // …another browser can't.
        $this->flushSession();
        $this->get(route('register.saved-upload', ['form' => 'buyer', 'field' => 'id_document']))->assertNotFound();
    }

    public function test_a_successful_registration_clears_the_kept_photos(): void
    {
        $this->post(route('register.post'), $this->payload(['phone' => 'bad']))->assertSessionHasErrors('phone');
        $this->assertNotEmpty(Storage::disk('local')->directories(RegistrationUploads::DIR));

        $this->post(route('register.post'), $this->payload())->assertSessionHasNoErrors();

        $this->assertNotNull(User::where('email', 'liza.s@example.com')->first());
        $this->assertSame([], Storage::disk('local')->directories(RegistrationUploads::DIR));
        $this->assertNull(session('registration_uploads.buyer'));
    }

    public function test_the_phone_number_is_accepted_however_it_is_typed(): void
    {
        $this->post(route('register.post'), $this->payload(['phone' => '+63 917-000 0222']))->assertSessionHasNoErrors();
        $this->assertSame('09170000222', User::where('email', 'liza.s@example.com')->value('phone'));
    }

    public function test_a_phone_number_that_is_not_a_mobile_number_is_explained(): void
    {
        $this->post(route('register.post'), $this->payload(['phone' => '12345']))
            ->assertSessionHasErrors(['phone' => __('auth.phone_invalid')]);
    }

    public function test_a_form_that_is_too_big_comes_back_with_a_message(): void
    {
        $this->call('POST', '/register', [], [], [], ['CONTENT_LENGTH' => 500 * 1024 * 1024, 'CONTENT_TYPE' => 'multipart/form-data'])
            ->assertRedirect('/register?upload=too_large');

        $this->get('/register?upload=too_large')->assertOk()->assertSee(__('auth.upload_form_too_large'));
    }

    public function test_people_sharing_one_network_are_not_refused_after_a_few_tries(): void
    {
        foreach (range(1, 8) as $i) {
            $this->post(route('register.post'), $this->payload(['phone' => sprintf('0917000%04d', $i), 'password_confirmation' => 'x']))
                ->assertStatus(302);
        }
    }

    public function test_abandoned_uploads_are_deleted_after_a_day(): void
    {
        Storage::disk('local')->put(RegistrationUploads::DIR . '/old/id_document.jpg', 'x');
        touch(Storage::disk('local')->path(RegistrationUploads::DIR . '/old/id_document.jpg'), now()->subDays(2)->timestamp);
        Storage::disk('local')->put(RegistrationUploads::DIR . '/fresh/id_document.jpg', 'x');

        $this->artisan('identity:purge-liveness-frames')->assertSuccessful();

        $this->assertSame([RegistrationUploads::DIR . '/fresh'], Storage::disk('local')->directories(RegistrationUploads::DIR));
    }

    public function test_both_forms_load_the_upload_helpers(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('window.smUploadText', false)->assertSee('data-registration-form', false);
        $this->get(route('register.seller'))->assertOk()->assertSee('window.smUploadText', false)->assertSee('data-registration-form', false);
    }
}
