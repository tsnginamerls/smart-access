<?php

namespace Tests\Feature;

use App\Mail\BuyerIdRejected;
use App\Mail\BuyerIdVerified;
use App\Mail\BuyerRegistrationReceived;
use App\Mail\SellerAccountApproved;
use App\Mail\SellerAccountRejected;
use App\Mail\SellerRegistrationReceived;
use App\Models\Seller;
use App\Models\User;
use App\Services\MailNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\LiveScan;
use Tests\TestCase;

/**
 * Account-approval email notifications, layered onto the existing
 * id_verification_status (buyers) / lgu_verified (sellers) system rather
 * than a new parallel gate — buyers stay ungated (they can shop
 * immediately), sellers stay gated by SellerApprovedMiddleware exactly as
 * before. This only adds email as a second notification channel alongside
 * the SMS that already fires on these same actions.
 */
class AccountApprovalEmailsTest extends TestCase
{
    use RefreshDatabase;

    // ---- Registration ----

    public function test_buyer_registration_emails_them_when_an_address_was_given(): void
    {
        Mail::fake();

        $this->post(route('register.post'), [
            'name'                  => 'Email Buyer',
            'phone'                 => '09111110010',
            'email'                 => 'buyer@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'buyer',
            'id_type'               => 'national_id',
            'id_number'             => '1234-5678-9012',
            'id_document'           => UploadedFile::fake()->image('id.jpg'),
            'id_document_back'      => UploadedFile::fake()->image('id-back.jpg'),
            'selfie'                => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'purok'                 => 'Purok 3',
            'barangay'              => 'Magosilom (Pob.)',
            'municipality'          => 'Cantilan',
        ]);

        Mail::assertQueued(BuyerRegistrationReceived::class, fn ($mail) => $mail->hasTo('buyer@example.com'));
    }

    public function test_registration_requires_a_real_looking_email(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $base = [
            'name' => 'Juan Buyer', 'phone' => '09111110777', 'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            'role' => 'buyer', 'id_type' => 'national_id', 'id_number' => '1234-5678-9012',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'id_document_back' => UploadedFile::fake()->image('b.jpg'),
            'selfie' => UploadedFile::fake()->image('s.jpg'), ...LiveScan::fields(), 'purok' => 'Purok 3', 'barangay' => 'Magosilom (Pob.)', 'municipality' => 'Cantilan',
        ];

        $this->post(route('register.post'), $base)->assertSessionHasErrors('email');
        $this->post(route('register.post'), $base + ['email' => 'juan@gmail.con'])
            ->assertSessionHasErrors(['email' => __('auth.email_typo', ['suggestion' => 'juan@gmail.com'])]);
        $this->assertDatabaseMissing('users', ['phone' => '09111110777']);
    }

    public function test_seller_registration_via_the_dedicated_form_emails_them_when_an_address_was_given(): void
    {
        Mail::fake();

        $this->post(route('register.seller.post'), [
            'name'               => 'Email Seller',
            'phone'              => '09111110012',
            'email'              => 'seller@example.com',
            'password'           => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name'      => 'Email Seller Shop',
            'bio'                => 'Selling local goods.',
            'latitude'           => 9.23,
            'longitude'          => 125.97,
            'purok'              => 'Purok 1',
            'barangay'           => 'Magosilom (Pob.)',
            'municipality'       => 'Cantilan',
            'id_type'            => 'national_id',
            'id_number'          => '1234-5678-9014',
            'id_document'        => UploadedFile::fake()->image('id.jpg'),
            'id_document_back'      => UploadedFile::fake()->image('id-back.jpg'),
            'selfie'                => UploadedFile::fake()->image('selfie.jpg'),
            ...LiveScan::fields(),
            'dti_cert'              => UploadedFile::fake()->create('dti.pdf', 100, 'application/pdf'),
            'accept_terms' => '1',
            'sanitary_permit'       => UploadedFile::fake()->create('sanitary.pdf', 100, 'application/pdf'),
            'barangay_clearance'    => UploadedFile::fake()->create('clearance.pdf', 100, 'application/pdf'),
        ]);

        Mail::assertQueued(SellerRegistrationReceived::class, fn ($mail) => $mail->hasTo('seller@example.com'));
    }

    // ---- Seller approve/reject ----

    private function makeSeller(?string $email = 'seller@example.com'): Seller
    {
        $user = User::factory()->create(['role' => 'seller', 'email' => $email]);

        return Seller::create(['user_id' => $user->id, 'business_name' => 'Test Shop']);
    }

    public function test_approving_a_seller_emails_them(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller();

        Livewire::actingAs($admin)->test(\App\Livewire\AdminSellers::class)->call('verify', $seller->id);

        Mail::assertQueued(SellerAccountApproved::class, fn ($mail) => $mail->hasTo('seller@example.com'));
    }

    public function test_rejecting_a_seller_emails_them_with_the_reason(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\AdminSellers::class)
            ->call('openRejectForm', $seller->id)
            ->set('rejectionReason', 'Blurry ID photo, please resubmit.')
            ->call('submitRejection');

        Mail::assertQueued(SellerAccountRejected::class, function ($mail) {
            return $mail->hasTo('seller@example.com') && $mail->reason === 'Blurry ID photo, please resubmit.';
        });
    }

    public function test_no_email_is_queued_when_the_seller_has_no_address_on_file(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->makeSeller(null);

        Livewire::actingAs($admin)->test(\App\Livewire\AdminSellers::class)->call('verify', $seller->id);

        Mail::assertNothingQueued();
    }

    // ---- Buyer ID verify/reject ----

    public function test_verifying_a_buyers_id_emails_them(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer', 'email' => 'idbuyer@example.com']);

        Livewire::actingAs($admin)->test(\App\Livewire\AdminBuyers::class)->call('verify', $buyer->id);

        Mail::assertQueued(BuyerIdVerified::class, fn ($mail) => $mail->hasTo('idbuyer@example.com'));
    }

    public function test_rejecting_a_buyers_id_emails_them_with_the_reason(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer', 'email' => 'idbuyer2@example.com']);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\AdminBuyers::class)
            ->call('openRejectForm', $buyer->id)
            ->set('rejectionReason', 'ID photo unreadable, please resubmit.')
            ->call('submitRejection');

        Mail::assertQueued(BuyerIdRejected::class, function ($mail) {
            return $mail->hasTo('idbuyer2@example.com') && $mail->reason === 'ID photo unreadable, please resubmit.';
        });
    }

    // ---- Buyers stay ungated (the explicit choice made for this feature) ----

    public function test_a_buyer_with_pending_id_verification_can_still_log_in_and_shop(): void
    {
        $buyer = User::factory()->create([
            'role' => 'buyer',
            'password' => bcrypt('password'),
            'id_verification_status' => 'pending',
        ]);

        $response = $this->post(route('login.post'), ['login' => $buyer->email, 'password' => 'password']);

        $response->assertRedirect(route('buyer.dashboard'));
        $this->assertAuthenticatedAs($buyer);
    }

    // ---- MailNotifier resilience ----

    public function test_mail_notifier_returns_false_and_does_not_throw_for_a_null_address(): void
    {
        $this->assertFalse(MailNotifier::send(null, new BuyerIdVerified(User::factory()->make())));
    }
}
