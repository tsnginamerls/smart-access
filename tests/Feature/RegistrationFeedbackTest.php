<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * Registration feedback: the live "already registered?" check while typing
 * (WebAuthController::registerCheck) and the progress screen's JSON answers
 * (registration-submit.js → X-Registration-Submit).
 */
class RegistrationFeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function check(string $field, string $value, string $role = 'buyer')
    {
        return $this->postJson(route('register.check'), compact('field', 'value', 'role'))->assertOk();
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

    public function test_a_phone_number_already_registered_is_flagged_however_it_is_typed(): void
    {
        User::factory()->create(['phone' => '+639171112222']);

        $this->check('phone', '0917 111 2222')->assertJson(['ok' => false, 'message' => __('identity.duplicate_phone')]);
        $this->check('phone', '09173334444')->assertJson(['ok' => true, 'message' => null]);
        $this->check('phone', '12345')->assertJson(['ok' => false, 'message' => __('auth.phone_invalid')]);
    }

    public function test_an_email_already_registered_or_mistyped_is_flagged(): void
    {
        User::factory()->create(['email' => 'juan.delacruz@gmail.com']);

        // The same Gmail inbox, written differently.
        $this->check('email', 'JuanDelaCruz+shop@gmail.com')->assertJson(['ok' => false, 'message' => __('identity.duplicate_email')]);
        $this->check('email', 'maria@gmail.con')->assertJson(['ok' => false]);
        $this->check('email', 'maria@example.com')->assertJson(['ok' => true]);
    }

    public function test_an_id_number_is_flagged_only_for_the_same_kind_of_account(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'id_number' => '1111-2222-3333']);
        $buyer->forceFill(['id_number_normalized' => '111122223333'])->save();

        $this->check('id_number', '1111 2222 3333', 'buyer')->assertJson(['ok' => false]);
        // One buyer + one seller account per person is allowed.
        $this->check('id_number', '1111 2222 3333', 'seller')->assertJson(['ok' => true]);
    }

    public function test_the_progress_screen_gets_the_new_accounts_page_on_success(): void
    {
        $response = $this->post(route('register.post'), $this->payload(), ['X-Registration-Submit' => '1', 'Accept' => 'application/json'])
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertAuthenticated();
        $this->assertSame(route('buyer.dashboard'), $response->json('redirect'));
        $this->get(route('buyer.dashboard'))->assertOk()->assertSee(__('auth.registered_welcome'));
    }

    public function test_the_progress_screen_is_sent_back_to_the_form_with_the_errors_and_values(): void
    {
        User::factory()->create(['phone' => '09170000222']);

        $response = $this->post(route('register.post'), $this->payload(), ['X-Registration-Submit' => '1', 'Accept' => 'application/json'])
            ->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertGuest();
        $this->assertSame(route('register'), $response->json('redirect'));
        $this->get($response->json('redirect'))->assertOk()
            ->assertSee(__('identity.duplicate_phone'))
            ->assertSee('value="Liza Soberano"', false)
            ->assertSee('window.smRegistrationRestore', false);
    }

    public function test_every_taken_detail_is_reported_at_once_even_with_another_mistake(): void
    {
        User::factory()->create(['role' => 'buyer', 'name' => 'Liza Soberano', 'phone' => '+639170000222', 'email' => 'liza.s@example.com']);

        // The password confirmation is wrong too — the taken details must still all be named.
        $response = $this->post(route('register.post'), $this->payload(['password_confirmation' => 'Nope#1234']),
            ['X-Registration-Submit' => '1', 'Accept' => 'application/json'])->assertStatus(422);

        $this->assertSame([
            ['label' => __('auth.taken_name'), 'value' => 'Liza Soberano'],
            ['label' => __('auth.taken_phone'), 'value' => '09170000222'],
            ['label' => __('auth.taken_email'), 'value' => 'liza.s@example.com'],
        ], $response->json('taken'));

        // The form page shows the same note, with the way out.
        $this->get($response->json('redirect'))->assertOk()
            ->assertSee('data-taken-note', false)
            ->assertSee(__('auth.taken_title'))
            ->assertSee('liza.s@example.com')
            ->assertSee(__('auth.taken_login'))
            ->assertSee(__('identity.duplicate_phone'))
            ->assertSee(__('validation.confirmed', ['attribute' => 'password']));
    }

    public function test_a_plain_form_post_gets_the_same_note(): void
    {
        User::factory()->create(['phone' => '09170000222']);

        $this->from(route('register'))->post(route('register.post'), $this->payload())
            ->assertRedirect(route('register'))
            ->assertSessionHas('registration_taken', fn ($taken) => count($taken) === 1 && $taken[0]['field'] === 'phone');
    }

    public function test_nothing_taken_means_no_note(): void
    {
        $this->from(route('register'))->post(route('register.post'), $this->payload(['password_confirmation' => 'Nope#1234']))
            ->assertSessionHas('registration_taken', []);
        $this->get(route('register'))->assertDontSee('data-taken-note', false);
    }

    public function test_a_namesake_who_says_so_is_not_listed_as_taken(): void
    {
        User::factory()->create(['role' => 'buyer', 'name' => 'Liza Soberano']);

        $this->post(route('register.post'), $this->payload(['name_is_different' => '1', 'password_confirmation' => 'Nope#1234']),
            ['X-Registration-Submit' => '1', 'Accept' => 'application/json'])
            ->assertStatus(422)->assertJson(['taken' => []]);
    }

    public function test_a_plain_form_post_still_redirects(): void
    {
        $this->from(route('register'))->post(route('register.post'), $this->payload(['password_confirmation' => 'nope']))
            ->assertRedirect(route('register'))->assertSessionHasErrors('password');
    }

    public function test_both_forms_have_the_progress_screen(): void
    {
        foreach (['register', 'register.seller'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('data-register-progress', false)->assertSee('window.smRegisterCheckUrl', false);
        }
    }
}
