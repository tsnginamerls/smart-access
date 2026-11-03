<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Livewire\SellerOrders;
use App\Mail\UserNotificationMail;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\HarvestAlert;
use App\Models\HarvestCalendar;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\SmsService;
use App\Services\UserNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

/**
 * Order-tracking and harvest-alert messages go **email first, SMS as
 * backup** (UserNotifier): people with an email get an email in their own
 * language; people without one (email is optional at sign-up), or whose
 * email fails, get a text instead.
 */
class OrderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer(); // run the deferred sends right away so we can check them
    }

    private function setUpCart(?string $buyerEmail = null, ?string $sellerEmail = 'seller@example.com'): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller', 'phone' => '09170000001', 'email' => $sellerEmail]);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Mango Farm']);
        $category = Category::create(['name_en' => 'Fruits', 'slug' => 'fruits-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Mangoes', 'name_bisaya' => 'Mangga', 'price' => 100, 'stock' => 10, 'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09170000002', 'email' => $buyerEmail]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 2]);

        return [$buyer, $sellerUser, $product];
    }

    private function checkout(User $buyer, string $payment): void
    {
        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('selectedItemIds', CartItem::where('user_id', $buyer->id)->pluck('id')->all())
            ->set('paymentMethod', $payment)
            ->call('checkout');
    }

    private function mailTo(string $email, string $subjectPattern): \Closure
    {
        return fn (UserNotificationMail $m) => $m->hasTo($email) && preg_match($subjectPattern, $m->subjectLine);
    }

    public function test_a_new_order_emails_the_seller_and_texts_a_buyer_who_has_no_email(): void
    {
        Mail::fake();
        [$buyer, $sellerUser] = $this->setUpCart(buyerEmail: null);

        $this->mock(SmsService::class, function ($mock) use ($buyer) {
            $mock->shouldReceive('send')->once()
                ->with($buyer->phone, Mockery::pattern('/^Smart Market: Salamat! Nadawat na ang imong order #.*P200\.00/'))
                ->andReturn(true);
        });

        $this->checkout($buyer, 'cod');

        // Seller has an email → email (Bisaya by default), not a text.
        Mail::assertSent(UserNotificationMail::class, $this->mailTo('seller@example.com', '/^Bag-ong order #/'));
        Mail::assertSentCount(1);
    }

    public function test_messages_use_the_recipients_own_language(): void
    {
        Mail::fake();
        [$buyer] = $this->setUpCart(buyerEmail: 'buyer@example.com');
        $buyer->forceFill(['locale' => 'en'])->save();

        $this->checkout($buyer, 'cod');

        Mail::assertSent(UserNotificationMail::class, function (UserNotificationMail $m) {
            return $m->hasTo('buyer@example.com')
                && str_starts_with($m->subjectLine, 'We received your order #')
                && in_array('Mangoes x2', $m->details, true)
                && ($m->details['Total'] ?? null) === '₱200.00';
        });
    }

    public function test_if_the_email_fails_the_same_message_goes_by_sms(): void
    {
        [$buyer] = $this->setUpCart(buyerEmail: 'buyer@example.com', sellerEmail: null);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail server down'));

        $this->mock(SmsService::class, function ($mock) use ($buyer) {
            $mock->shouldReceive('send')->once()->with('09170000001', Mockery::pattern('/bag-ong order/i'))->andReturn(true);
            $mock->shouldReceive('send')->once()->with($buyer->phone, Mockery::pattern('/Nadawat na ang imong order/'))->andReturn(true);
        });

        $this->checkout($buyer, 'cod');
    }

    public function test_a_gcash_order_notifies_nobody_until_paid_and_only_once(): void
    {
        Mail::fake();
        config(['services.paymongo.secret_key' => '']); // demo mode marks it paid on /pay
        [$buyer] = $this->setUpCart(buyerEmail: 'buyer@example.com');

        $this->checkout($buyer, 'gcash');
        Mail::assertNothingSent();

        $order = Order::firstOrFail();
        $this->actingAs($buyer)->get(route('buyer.pay', $order))->assertRedirect();
        $this->actingAs($buyer)->get(route('buyer.pay', $order))->assertRedirect(); // a second "paid" must not resend

        Mail::assertSent(UserNotificationMail::class, $this->mailTo('seller@example.com', '/^Bag-ong bayad nga order #/'));
        Mail::assertSent(UserNotificationMail::class, $this->mailTo('buyer@example.com', '/^Nadawat ang bayad/'));
        Mail::assertSentCount(2);
    }

    public function test_confirming_and_marking_ready_email_the_buyer_with_the_pickup_code(): void
    {
        Mail::fake();
        [$buyer, $sellerUser] = $this->setUpCart(buyerEmail: 'buyer@example.com');
        $this->checkout($buyer, 'cod');
        $order = Order::firstOrFail();

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('confirmOrder', $order->id);
        Mail::assertSent(UserNotificationMail::class, $this->mailTo('buyer@example.com', '/^Nakumpirma ang order #/'));

        Livewire::actingAs($sellerUser)->test(SellerOrders::class)->call('markOrderReady', $order->id);
        $code = $order->fresh()->delivery_otp;
        Mail::assertSent(UserNotificationMail::class, fn (UserNotificationMail $m) => $m->hasTo('buyer@example.com') && $m->code === $code);
    }

    public function test_harvest_alert_emails_a_buyer_with_an_email_and_texts_one_without(): void
    {
        Mail::fake();
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Mango Farm']);
        $category = Category::create(['name_en' => 'Fruits', 'slug' => 'fruits-' . uniqid(), 'active' => true]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Mangoes', 'name_bisaya' => 'Mangga', 'price' => 100, 'stock' => 10, 'active' => true]);
        HarvestCalendar::create(['product_id' => $product->id, 'month' => now()->month, 'availability' => 'in_season']);

        $withEmail = User::factory()->create(['role' => 'buyer', 'email' => 'fan@example.com']);
        $phoneOnly = User::factory()->create(['role' => 'buyer', 'email' => null, 'phone' => '09179999999']);
        $a1 = HarvestAlert::create(['product_id' => $product->id, 'user_id' => $withEmail->id]);
        $a2 = HarvestAlert::create(['product_id' => $product->id, 'user_id' => $phoneOnly->id]);

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldReceive('send')->once()
                ->with('09179999999', Mockery::pattern('/Ang Mangga kay panahon na karong bulana.*i-tap ang bell/'))
                ->andReturn(true);
        });

        $this->artisan('harvest:notify')->assertSuccessful();

        Mail::assertSent(UserNotificationMail::class, $this->mailTo('fan@example.com', '/^Panahon na sa Mangga/'));
        $this->assertNotNull($a1->fresh()->notified_at);
        $this->assertNotNull($a2->fresh()->notified_at);
    }

    public function test_someone_with_no_email_and_no_phone_is_skipped_quietly(): void
    {
        $user = User::factory()->create(['role' => 'buyer', 'email' => null, 'phone' => null]);

        $this->assertNull(app(UserNotifier::class)->deliver($user, 'delivered', ['order' => 'SM-1']));
    }

    public function test_a_rejected_sms_is_logged_instead_of_failing_silently(): void
    {
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['error' => 'Insufficient credits'], 402)]);
        Log::shouldReceive('error')->once()->with(Mockery::pattern('/Semaphore SMS rejected \(402\).*Insufficient credits/'));

        $this->assertFalse(app(SmsService::class)->send('09170000002', 'hello'));
    }

    public function test_harvest_alerts_run_on_any_scheduler_tick_by_day_but_not_at_night(): void
    {
        // Laravel captures "now" when routes/console.php is loaded, so set the
        // clock first and boot a fresh app (as each real schedule:run does).
        $dueAt = function (string $time): bool {
            $this->travelTo(\Illuminate\Support\Carbon::parse($time, 'Asia/Manila'));
            $this->refreshApplication();

            $event = collect($this->app->make(\Illuminate\Console\Scheduling\Schedule::class)->events())
                ->first(fn ($e) => str_contains($e->command, 'harvest:notify'));

            return $event->isDue($this->app) && $event->filtersPass($this->app);
        };

        // An outside pinger landing at an odd minute (10:07am) still triggers it…
        $this->assertTrue($dueAt('2026-01-15 10:07'));
        // …but nobody is messaged at 2:30am.
        $this->assertFalse($dueAt('2026-01-15 02:30'));
    }
}
