<?php

namespace Tests\Feature;

use App\Livewire\AdminRiders;
use App\Livewire\RiderDashboard;
use App\Mail\UserNotificationMail;
use App\Models\AdminTwoFactorCode;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AccountModeration;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Riders use one-time codes sent by EMAIL (the rider's Gmail), as the
 * capstone paper describes — never SMS:
 *   - sign-in: password, then a 6-digit code emailed to the rider;
 *   - delivery handover: the buyer gets a 6-digit code by email when the
 *     order goes out for delivery, and the rider must enter it to mark the
 *     order delivered.
 */
class RiderEmailOtpTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::fake();
        $this->withoutDefer();
    }

    private function rider(array $attributes = []): User
    {
        $rider = User::factory()->create(array_merge(['role' => 'buyer', 'email' => 'ramil.rider@gmail.com', 'phone' => '09181112222', 'password' => 'Rider-pass1'], $attributes));
        $rider->forceFill(['is_rider' => true, 'id_verification_status' => 'verified'])->save();

        return $rider;
    }

    private function latestCode(User $user): ?string
    {
        return AdminTwoFactorCode::where('user_id', $user->id)->whereNull('used_at')->latest('id')->value('code');
    }

    // ── Sign-in ──────────────────────────────────────────────────────────

    public function test_a_rider_signs_in_with_the_password_and_a_code_emailed_to_their_gmail(): void
    {
        $rider = $this->rider();

        $this->post(route('login.post'), ['login' => $rider->email, 'password' => 'Rider-pass1'])
            ->assertRedirect(route('rider-code.form'));
        $this->assertGuest();

        Mail::assertSent(UserNotificationMail::class, fn ($m) => $m->hasTo('ramil.rider@gmail.com') && $m->code === $this->latestCode($rider));
        Http::assertNothingSent(); // no SMS
        $this->get(route('rider-code.form'))->assertOk()->assertSee('r••••••@gmail.com', false);

        $this->post(route('rider-code.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = $this->latestCode($rider);
        $this->post(route('rider-code.verify'), ['code' => $code])->assertRedirect(route('rider.dashboard'));
        $this->assertAuthenticatedAs($rider);
        $this->assertNull($this->latestCode($rider), 'the code is used up');
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $rider->id]);
    }

    public function test_resending_voids_the_old_code(): void
    {
        $rider = $this->rider();
        $this->post(route('login.post'), ['login' => $rider->phone, 'password' => 'Rider-pass1']);
        $first = $this->latestCode($rider);

        $this->post(route('rider-code.resend'))->assertRedirect(route('rider-code.form'));
        $second = $this->latestCode($rider);
        $this->assertNotNull($second);
        Mail::assertSent(UserNotificationMail::class, 2);

        if ($first !== $second) {
            $this->post(route('rider-code.verify'), ['code' => $first])->assertSessionHasErrors('code');
        }
        $this->post(route('rider-code.verify'), ['code' => $second])->assertRedirect(route('rider.dashboard'));
    }

    public function test_a_rider_suspended_while_the_code_was_pending_is_refused(): void
    {
        $rider = $this->rider();
        $this->post(route('login.post'), ['login' => $rider->email, 'password' => 'Rider-pass1']);
        $code = $this->latestCode($rider);

        app(AccountModeration::class)->suspend($rider, now()->addDays(3), 'order_abuse', 'Left three deliveries unfinished.', $this->admin());

        $this->post(route('rider-code.verify'), ['code' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_riders_cannot_use_the_sms_code_sign_in(): void
    {
        $rider = $this->rider();
        $sms = $this->mock(SmsService::class);
        $sms->shouldNotReceive('send');

        $this->post(route('otp.send'), ['phone' => $rider->phone])->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_a_rider_without_an_email_still_signs_in_and_the_admin_is_shown_the_gap(): void
    {
        $rider = $this->rider(['email' => null, 'phone' => '09183334444']);

        $this->post(route('login.post'), ['login' => '09183334444', 'password' => 'Rider-pass1'])->assertRedirect(route('rider.dashboard'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.rider_no_email']);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.riders'))->assertOk()->assertSee("No email — sign-in code can't be sent", false);

        Livewire::actingAs($admin)->test(AdminRiders::class)
            ->call('editEmail', $rider->id)->set('editingEmail', 'not-an-email')->call('saveEmail')->assertHasErrors('editingEmail')
            ->set('editingEmail', 'Ramil.Rider2@Gmail.com')->call('saveEmail')->assertHasNoErrors();
        $this->assertSame('ramil.rider2@gmail.com', $rider->fresh()->email);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.rider_email_updated']);
    }

    public function test_new_rider_accounts_need_an_email(): void
    {
        Livewire::actingAs($this->admin())->test(AdminRiders::class)
            ->call('openCreate')
            ->set('newName', 'Rider Lanuza')->set('newPhone', '09175556666')->set('newPassword', 'temp-pass-1')
            ->set('newMunicipality', 'Lanuza')
            ->call('createRider')->assertHasErrors('newEmail');
    }

    // ── Delivery handover code ───────────────────────────────────────────

    private function deliveryOrder(User $rider, string $stage = 'picked_up'): Order
    {
        $seller = $this->seller();
        $product = $this->product($seller);
        $buyer = $this->buyer(['email' => 'buyer.maria@gmail.com', 'phone' => '09179998877']);

        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 100, 'total' => 100,
            'payment_method' => 'gcash', 'payment_status' => 'paid',
            'fulfillment_method' => 'delivery', 'delivery_address' => 'Gamuton, Carrascal',
            'rider_id' => $rider->id, 'delivery_status' => $stage, 'assigned_at' => now(),
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id, 'qty' => 1, 'unit_price' => 100, 'subtotal' => 100]);

        return $order;
    }

    public function test_out_for_delivery_emails_the_buyer_a_code_the_rider_must_enter(): void
    {
        $rider = $this->rider();
        $order = $this->deliveryOrder($rider);
        $page = Livewire::actingAs($rider)->test(RiderDashboard::class);

        $page->call('advance', $order->id); // → out for delivery
        $order->refresh();
        $this->assertSame('out_for_delivery', $order->delivery_status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $order->delivery_otp);
        Mail::assertSent(UserNotificationMail::class, fn ($m) => $m->hasTo('buyer.maria@gmail.com') && $m->code === $order->delivery_otp);
        Http::assertNothingSent(); // email only, no SMS

        // The buyer also sees it on their order page.
        $this->actingAs($order->buyer)->get(route('buyer.order-detail', $order))->assertOk()
            ->assertSee('data-delivery-code', false)->assertSee($order->delivery_otp);
        $this->actingAs($rider); // back to the rider for the handover

        // Wrong code → refused; right code → delivered, and the code is used up.
        $page->call('openDeliverModal', $order->id)->set('handoverCode', '111111')->call('deliverWithProof')->assertHasErrors('handoverCode');
        $this->assertSame('out_for_delivery', $order->fresh()->delivery_status);

        $page->set('handoverCode', $order->delivery_otp)->call('deliverWithProof')->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('delivered', $order->delivery_status);
        $this->assertNull($order->delivery_otp);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.delivery_status_changed', 'subject_id' => $order->id]);
    }

    public function test_an_expired_code_is_refused_and_the_rider_can_have_a_new_one_sent(): void
    {
        $rider = $this->rider();
        $order = $this->deliveryOrder($rider, 'out_for_delivery');
        $order->forceFill(['delivery_otp' => '123456', 'delivery_otp_expires_at' => now()->subMinute()])->save();

        $page = Livewire::actingAs($rider)->test(RiderDashboard::class)->call('openDeliverModal', $order->id)
            ->set('handoverCode', '123456')->call('deliverWithProof')->assertHasErrors('handoverCode');

        $page->call('resendHandoverCode');
        $order->refresh();
        $this->assertNotSame('123456', $order->delivery_otp);
        $this->assertTrue($order->delivery_otp_expires_at->isFuture());
        Mail::assertSent(UserNotificationMail::class, fn ($m) => $m->code === $order->delivery_otp);

        // At most once a minute.
        $page->call('resendHandoverCode');
        Mail::assertSent(UserNotificationMail::class, 1);

        $page->set('handoverCode', $order->delivery_otp)->call('deliverWithProof')->assertHasNoErrors();
        $this->assertSame('delivered', $order->fresh()->delivery_status);
    }

    public function test_the_handover_code_never_falls_back_to_sms(): void
    {
        $rider = $this->rider();
        $order = $this->deliveryOrder($rider);
        $order->buyer->forceFill(['email' => null])->save(); // nothing to email → still no SMS

        $sms = $this->mock(SmsService::class);
        $sms->shouldNotReceive('send');

        Livewire::actingAs($rider)->test(RiderDashboard::class)->call('advance', $order->id);
        $this->assertNotNull($order->fresh()->delivery_otp); // still on the buyer's order page
    }
}
