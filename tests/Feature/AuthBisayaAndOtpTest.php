<?php

namespace Tests\Feature;

use App\Livewire\AdminBuyers;
use App\Mail\BuyerIdVerified;
use App\Mail\SellerAccountApproved;
use App\Models\OtpCode;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * IT-expert feedback on sign-in/registration: pages in Bisaya, the correct
 * SMS code signs the account straight in, and approval notices reach the
 * user (email/Gmail, SMS when there's no email) in their own language.
 */
class AuthBisayaAndOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.semaphore.key' => null]); // dev mode: the code is flashed, nothing is texted
    }

    // ── Phone lookup ────────────────────────────────────────────────────

    public function test_find_by_phone_accepts_any_common_format(): void
    {
        $user = User::factory()->create(['phone' => '09171234567']);

        foreach (['09171234567', '+639171234567', '639171234567', '0917 123 4567', '0917-123-4567'] as $typed) {
            $this->assertTrue($user->is(User::findByPhone($typed)), $typed);
        }
        $this->assertNull(User::findByPhone('09999999999'));
        $this->assertNull(User::findByPhone('abc'));
    }

    // ── OTP sign-in ─────────────────────────────────────────────────────

    public function test_the_correct_code_signs_the_account_straight_in_whatever_format_was_typed(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);

        $this->post(route('otp.send'), ['phone' => '+63 917 123 4567'])->assertRedirect(route('login'));
        $code = session('otp_dev_code');
        $this->assertNotNull($code);
        $this->assertSame('09171234567', session('otp_login.phone'));

        $this->post(route('otp.verify'), ['code' => $code])->assertRedirect();

        $this->assertAuthenticatedAs($buyer);
        $this->assertNull(session('otp_login'));
    }

    public function test_a_wrong_code_keeps_the_code_screen_open_with_an_error(): void
    {
        User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $this->post(route('otp.send'), ['phone' => '09171234567']);
        $code = session('otp_dev_code');

        $this->post(route('otp.verify'), ['code' => $code === '111111' ? '222222' : '111111'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertNotNull(session('otp_login'), 'the pending sign-in must survive a typo');
        $this->get(route('login'))->assertOk()->assertSee(__('auth.otp_change_number'));

        // …and the right code still works afterwards.
        $this->post(route('otp.verify'), ['code' => $code]);
        $this->assertAuthenticated();
    }

    public function test_spaces_in_the_typed_code_are_ignored(): void
    {
        User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $this->post(route('otp.send'), ['phone' => '09171234567']);
        $code = session('otp_dev_code');

        $this->post(route('otp.verify'), ['code' => substr($code, 0, 3) . ' ' . substr($code, 3)]);

        $this->assertAuthenticated();
    }

    public function test_no_code_is_sent_to_a_number_without_an_account(): void
    {
        $this->post(route('otp.send'), ['phone' => '09170000000'])
            ->assertSessionHasErrors(['phone' => __('auth.otp_no_account')]);

        $this->assertSame(0, OtpCode::count());
        $this->assertNull(session('otp_login'));
    }

    public function test_an_expired_or_missing_pending_sign_in_asks_for_a_new_code(): void
    {
        $this->post(route('otp.verify'), ['code' => '123456'])
            ->assertSessionHasErrors(['code' => __('auth.otp_restart')]);
        $this->assertGuest();
    }

    public function test_use_a_different_number_clears_the_pending_sign_in(): void
    {
        User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $this->post(route('otp.send'), ['phone' => '09171234567']);

        $this->post(route('otp.cancel'))->assertRedirect(route('login'));

        $this->assertNull(session('otp_login'));
    }

    public function test_an_admin_with_2fa_still_has_to_pass_2fa_after_the_sms_code(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['admin_2fa_enabled' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '09171234567', 'email' => 'admin@example.com']);

        $this->post(route('otp.send'), ['phone' => '09171234567']);
        $this->post(route('otp.verify'), ['code' => session('otp_dev_code')])
            ->assertRedirect(route('2fa.verify'));

        $this->assertGuest();
        $this->assertSame($admin->id, session('pending_2fa_user_id'));
    }

    public function test_maintenance_mode_blocks_non_admins_on_sms_sign_in_too(): void
    {
        SiteSetting::current()->update(['maintenance_mode' => true]);
        User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);

        // The site-wide maintenance middleware stops SMS sign-in before any
        // code is sent (only /login and /logout stay reachable).
        $this->post(route('otp.send'), ['phone' => '09171234567'])->assertStatus(503);

        $this->assertSame(0, OtpCode::count());
        $this->assertGuest();
    }

    // ── Pages in Bisaya ─────────────────────────────────────────────────

    public function test_login_and_registration_pages_are_in_bisaya_by_default(): void
    {
        app()->setLocale('bsy');

        $this->get(route('login'))->assertOk()
            ->assertSee('<title>' . __('auth.page_title_sign_in', [], 'bsy'), false);

        $this->get(route('register'))->assertOk()
            ->assertSee(__('auth.id_section_title', [], 'bsy'))
            ->assertSee(__('auth.id_type_drivers_license', [], 'bsy'))
            ->assertSee(__('auth.delivery_address_title', [], 'bsy'))
            ->assertDontSee('Identity verification')
            ->assertDontSee('Photo of your ID')
            ->assertDontSee('Delivery address');

        $this->get(route('register.seller'))->assertOk()
            ->assertSee(__('identity.scan_title', [], 'bsy')) // the selfie comes from the live face scan
            ->assertDontSee('Identity Verification')
            ->assertDontSee('Click to upload file');
    }

    public function test_seller_registration_labels_are_no_longer_shouty_uppercase(): void
    {
        $html = $this->get(route('register.seller'))->assertOk()->getContent();

        $this->assertStringNotContainsString('font-bold text-stone-700 mb-1.5 uppercase tracking-wide', $html);
        $this->assertStringNotContainsString('text-xs font-bold text-orange-600 uppercase tracking-wide', $html);
    }

    // ── Approval notices in the recipient's language ────────────────────

    public function test_the_seller_approval_email_is_in_the_sellers_language(): void
    {
        $bsy = User::factory()->create(['role' => 'seller', 'locale' => null]);
        Seller::create(['user_id' => $bsy->id, 'business_name' => 'Tindahan ni Nena']);
        $en = User::factory()->create(['role' => 'seller', 'locale' => 'en']);
        Seller::create(['user_id' => $en->id, 'business_name' => 'English Shop']);

        $this->assertSame(__('notify.account_seller_approved.subject', [], 'bsy'), (new SellerAccountApproved($bsy))->envelope()->subject);
        $this->assertSame("You're approved to sell on Smart Market", (new SellerAccountApproved($en))->envelope()->subject);
        $this->assertStringContainsString('Tindahan ni Nena', (new SellerAccountApproved($bsy->fresh()))->render());
    }

    public function test_a_verified_buyer_gets_an_email_or_an_sms_when_there_is_no_email(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $withEmail = User::factory()->create(['role' => 'buyer', 'email' => 'buyer@gmail.com', 'id_verification_status' => 'pending']);
        $phoneOnly = User::factory()->create(['role' => 'buyer', 'email' => null, 'phone' => '09170001111', 'id_verification_status' => 'pending']);

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldReceive('sendLater')->once()
                ->with('09170001111', __('notify.account_buyer_verified.sms', [], 'bsy'))
                ->andReturn(true);
        });

        Livewire::actingAs($admin)->test(AdminBuyers::class)->call('verify', $withEmail->id);
        Livewire::actingAs($admin)->test(AdminBuyers::class)->call('verify', $phoneOnly->id);

        Mail::assertQueued(BuyerIdVerified::class, fn ($mail) => $mail->hasTo('buyer@gmail.com'));
        Mail::assertQueued(BuyerIdVerified::class, 1);
    }
}
