<?php

namespace Tests\Feature;

use App\Livewire\IdVerificationCard;
use App\Models\AccountDuplicateFlag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Buyers and sellers can add (or fix) their government ID and live face scan
 * from their profile (IdVerificationCard), and registration refuses details
 * another account already uses — mobile number, email, ID number, and now the
 * exact full name (unless they say they're a different person).
 */
class IdVerificationProfileTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function withoutId(array $attributes = []): User
    {
        $user = $this->buyer($attributes);
        // Older accounts: "pending" but nothing on file.
        $user->forceFill(['id_verification_status' => 'pending', 'id_document_path' => null, 'id_document_back_path' => null, 'selfie_path' => null])->save();

        return $user;
    }

    private function scan($component)
    {
        $fields = LiveScan::fields();

        return $component
            ->set('selfie', UploadedFile::fake()->image('live-selfie.jpg', 720, 540))
            ->set('liveness_frames', $fields['liveness_frames'])
            ->set('liveness_result', $fields['liveness_result'])
            ->set('face_scan_consent', true);
    }

    public function test_a_buyer_without_an_id_adds_it_from_settings(): void
    {
        $buyer = $this->withoutId();

        $this->actingAs($buyer)->get(route('buyer.settings'))->assertOk()
            ->assertSee('data-id-verification="missing"', false)->assertSee('data-id-form', false);

        $card = Livewire::actingAs($buyer)->test(IdVerificationCard::class)->assertSet('editing', true);
        // Everything is required the first time.
        $card->call('submit')->assertHasErrors(['id_type', 'id_number', 'id_document', 'id_document_back', 'selfie']);

        $this->scan($card)
            ->set('id_type', 'national_id')->set('id_number', '1234-5678-9012')
            ->set('id_document', UploadedFile::fake()->image('front.jpg'))
            ->set('id_document_back', UploadedFile::fake()->image('back.jpg'))
            ->call('submit')->assertHasNoErrors()->assertSet('editing', false)->assertDispatched('toast');

        $buyer->refresh();
        $this->assertSame('pending', $buyer->id_verification_status);
        $this->assertSame('123456789012', $buyer->id_number_normalized);
        $this->assertSame('passed', $buyer->liveness_status);
        Storage::disk('local')->assertExists($buyer->id_document_path);
        Storage::disk('local')->assertExists($buyer->selfie_path);
        $this->assertCount(2, $buyer->selfie_liveness_frames);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.id_submitted']);
        $this->actingAs($buyer)->get(route('buyer.settings'))->assertSee('data-id-verification="pending"', false);
    }

    public function test_a_rejected_id_shows_the_reason_and_needs_something_new(): void
    {
        $buyer = $this->buyer();
        $buyer->forceFill([
            'id_verification_status' => 'rejected', 'id_rejection_reason' => 'The photo is blurry',
            'id_type' => 'national_id', 'id_number' => '1111', 'id_document_path' => 'id-documents/a.jpg',
            'id_document_back_path' => 'id-documents/b.jpg', 'selfie_path' => 'selfies/c.jpg', 'id_ocr_status' => 'mismatch',
        ])->save();

        $this->actingAs($buyer)->get(route('buyer.settings'))->assertSee('The photo is blurry');

        $card = Livewire::actingAs($buyer)->test(IdVerificationCard::class)->assertSet('editing', true);
        $card->call('submit')->assertHasErrors(['id_document' => __('idverify.nothing_new')]);

        $card->set('id_document', UploadedFile::fake()->image('sharp-front.jpg'))->call('submit')->assertHasNoErrors();
        $buyer->refresh();
        $this->assertSame('pending', $buyer->id_verification_status);
        $this->assertNull($buyer->id_rejection_reason);
        $this->assertNull($buyer->id_ocr_status, 'the admin re-checks the new photo');
        $this->assertSame('selfies/c.jpg', $buyer->selfie_path, 'the face scan on file is kept');
    }

    public function test_a_verified_id_cannot_be_changed(): void
    {
        $buyer = $this->buyer();
        $buyer->forceFill(['id_verification_status' => 'verified', 'id_verified_at' => now(), 'id_document_path' => 'a', 'id_document_back_path' => 'b', 'selfie_path' => 'c'])->save();

        $this->actingAs($buyer)->get(route('buyer.settings'))->assertSee('data-id-verification="verified"', false)->assertDontSee('data-id-form', false);
        Livewire::actingAs($buyer)->test(IdVerificationCard::class)->call('startEditing')->assertForbidden();
    }

    public function test_an_id_number_another_buyer_uses_is_refused_but_your_own_is_fine(): void
    {
        $other = $this->buyer();
        $other->forceFill(['id_number' => '5555-6666', 'id_number_normalized' => '55556666'])->save();
        $buyer = $this->withoutId();

        $card = $this->scan(Livewire::actingAs($buyer)->test(IdVerificationCard::class))
            ->set('id_type', 'umid')->set('id_number', '5555 6666')
            ->set('id_document', UploadedFile::fake()->image('front.jpg'))
            ->set('id_document_back', UploadedFile::fake()->image('back.jpg'))
            ->call('submit')->assertHasErrors('id_number');
        $this->assertNull($buyer->fresh()->id_document_path);

        // Updating your own pending ID with the same number isn't a duplicate of yourself.
        $buyer->forceFill(['id_verification_status' => 'pending', 'id_number' => '7777', 'id_number_normalized' => '7777',
            'id_document_path' => 'a', 'id_document_back_path' => 'b', 'selfie_path' => 'c', 'id_type' => 'umid'])->save();
        Livewire::actingAs($buyer)->test(IdVerificationCard::class)->assertSet('editing', false)
            ->call('startEditing')->set('id_document', UploadedFile::fake()->image('new.jpg'))->call('submit')->assertHasNoErrors();
    }

    public function test_sellers_have_the_card_on_their_profile(): void
    {
        $seller = $this->seller();
        $this->actingAs($seller->user)->get(route('seller.profile'))->assertOk()->assertSee('data-id-verification', false);
    }

    // ── Duplicate details at registration ───────────────────────────────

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

    public function test_registration_refuses_a_taken_number_email_or_name_with_a_clear_message(): void
    {
        User::factory()->create(['role' => 'buyer', 'name' => 'Liza  Soberano', 'phone' => '+639170000222', 'email' => 'Liza.S@Example.com', 'municipality' => 'Lanuza']);

        $this->post(route('register.post'), $this->payload(['phone' => '0917 000 0222']))
            ->assertSessionHasErrors(['phone' => __('identity.duplicate_phone')]);
        $this->post(route('register.post'), $this->payload(['phone' => '09179999999', 'email' => 'liza.s@example.com']))
            ->assertSessionHasErrors(['email' => __('identity.duplicate_email')]);
        $this->post(route('register.post'), $this->payload(['phone' => '09179999999', 'email' => 'new@example.com', 'name' => 'liza soberano.']))
            ->assertSessionHasErrors(['name' => __('identity.duplicate_name', ['role' => __('identity.role_buyer')])]);

        $this->assertSame(1, User::count());
    }

    public function test_a_different_person_with_the_same_name_can_register_and_is_flagged(): void
    {
        $first = User::factory()->create(['role' => 'buyer', 'name' => 'Liza Soberano', 'municipality' => 'Lanuza']);

        $this->post(route('register.post'), $this->payload(['name_is_different' => '1']))->assertSessionHasNoErrors();

        $new = User::where('email', 'liza.s@example.com')->firstOrFail();
        $this->assertTrue(AccountDuplicateFlag::where('user_id', $new->id)->where('matched_user_id', $first->id)->where('reason', 'same_name')->exists());
    }

    public function test_the_same_name_as_a_seller_is_not_a_duplicate_buyer(): void
    {
        $this->seller([], ['name' => 'Liza Soberano']);

        $this->post(route('register.post'), $this->payload())->assertSessionHasNoErrors();
    }

    public function test_the_live_check_warns_about_a_taken_name(): void
    {
        User::factory()->create(['role' => 'buyer', 'name' => 'Juan Dela Cruz']);

        $this->postJson(route('register.check'), ['field' => 'name', 'value' => 'juan dela cruz', 'role' => 'buyer'])->assertJson(['ok' => false]);
        $this->postJson(route('register.check'), ['field' => 'name', 'value' => 'Juan Dela Cruz', 'role' => 'seller'])->assertJson(['ok' => true]);
        $this->postJson(route('register.check'), ['field' => 'name', 'value' => 'Pedro Penduko', 'role' => 'buyer'])->assertJson(['ok' => true]);
    }
}
