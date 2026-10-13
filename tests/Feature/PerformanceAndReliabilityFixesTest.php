<?php

namespace Tests\Feature;

use App\Livewire\AdminAnalytics;
use App\Livewire\AdminOverview;
use App\Livewire\BuyerOrders;
use App\Models\Order;
use App\Models\User;
use App\Services\RiderAssignmentService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression coverage for a broad performance/reliability pass:
 *  - RiderAssignmentService no longer runs a query per candidate rider.
 *  - AdminAnalytics/AdminOverview are now cached but still correct.
 *  - BuyerOrders' per-status counts are now one grouped query.
 *  - OTP send surfaces a real error instead of always claiming success
 *    when the SMS gateway is configured but fails to deliver.
 */
class PerformanceAndReliabilityFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Array cache store persists across test methods in the same
        // process — start each test from a clean cache.
        Cache::flush();
    }

    public function test_rider_assignment_picks_the_rider_with_fewer_active_deliveries(): void
    {
        $busyRider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Carmen']);
        $freeRider = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Carmen']);

        Order::create(['buyer_id' => User::factory()->create()->id, 'status' => 'ready', 'subtotal' => 1, 'total' => 1, 'rider_id' => $busyRider->id, 'delivery_status' => 'assigned']);
        Order::create(['buyer_id' => User::factory()->create()->id, 'status' => 'ready', 'subtotal' => 1, 'total' => 1, 'rider_id' => $busyRider->id, 'delivery_status' => 'picked_up']);
        // A delivered order shouldn't count against the busy rider.
        Order::create(['buyer_id' => User::factory()->create()->id, 'status' => 'completed', 'subtotal' => 1, 'total' => 1, 'rider_id' => $busyRider->id, 'delivery_status' => 'delivered']);

        $best = app(RiderAssignmentService::class)->findBestAvailableRider('Carmen');

        $this->assertSame($freeRider->id, $best->id);
    }

    public function test_rider_assignment_prefers_the_sellers_own_municipality(): void
    {
        $sameTown = User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Lanuza']);
        User::factory()->create(['role' => 'buyer', 'is_rider' => true, 'rider_status' => 'available', 'municipality' => 'Madrid']);

        $best = app(RiderAssignmentService::class)->findBestAvailableRider('Lanuza');

        $this->assertSame($sameTown->id, $best->id);
    }

    public function test_admin_analytics_stats_reflect_current_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'buyer']);
        User::factory()->create(['role' => 'buyer']);

        $component = Livewire::actingAs($admin)->test(AdminAnalytics::class);

        $this->assertSame(2, $component->viewData('stats')['total_buyers']);
    }

    public function test_admin_overview_stats_reflect_current_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'buyer']);

        $component = Livewire::actingAs($admin)->test(AdminOverview::class);

        $this->assertSame(1, $component->viewData('stats')['total_buyers']);
    }

    public function test_buyer_orders_counts_are_grouped_correctly(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 1, 'total' => 1]);
        Order::create(['buyer_id' => $buyer->id, 'status' => 'completed', 'subtotal' => 1, 'total' => 1]);
        Order::create(['buyer_id' => $buyer->id, 'status' => 'completed', 'subtotal' => 1, 'total' => 1]);

        $counts = Livewire::actingAs($buyer)->test(BuyerOrders::class)->viewData('counts');

        $this->assertSame(3, $counts['all']);
        $this->assertSame(1, $counts['to_ship']);
        $this->assertSame(2, $counts['completed']);
        $this->assertSame(0, $counts['cancelled']);
    }

    public function test_otp_send_shows_an_error_when_the_gateway_fails_though_a_key_is_configured(): void
    {
        config(['services.semaphore.key' => 'fake-key-for-test']);
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234501']);

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldReceive('send')->andReturn(false);
        });

        $response = $this->post(route('otp.send'), ['phone' => $buyer->phone]);

        $response->assertSessionHasErrors('phone');
        $response->assertSessionMissing('otp_sent');
    }

    public function test_otp_send_succeeds_in_dev_mode_without_a_configured_key(): void
    {
        config(['services.semaphore.key' => null]);
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234502']);

        $response = $this->post(route('otp.send'), ['phone' => $buyer->phone]);

        // The pending SMS sign-in now lives in the session until it succeeds
        // (it used to be a one-request flash) — see WebAuthController::otpSendPost().
        $response->assertSessionHas('otp_login.phone', $buyer->phone);
        $response->assertSessionHas('otp_dev_code');
    }

    public function test_otp_code_is_never_shown_on_screen_in_production_without_a_key(): void
    {
        // Without a key, dev mode flashes the code so it can be typed in. On
        // the live site that would let anyone sign in to any account by
        // phone number, so production must fail honestly instead.
        config(['services.semaphore.key' => null]);
        $this->app->detectEnvironment(fn () => 'production');
        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234504']);

        // Production re-enables CSRF checks even in tests, so send a token
        // the way a browser would.
        $response = $this->withSession(['_token' => 'test-token'])
            ->post(route('otp.send'), ['_token' => 'test-token', 'phone' => $buyer->phone]);

        $response->assertSessionHasErrors('phone');
        $response->assertSessionMissing('otp_dev_code');
        $response->assertSessionMissing('otp_login');
    }

    public function test_password_reset_otp_send_shows_an_error_when_the_gateway_fails(): void
    {
        config(['services.semaphore.key' => 'fake-key-for-test']);
        $user = User::factory()->create(['role' => 'buyer', 'phone' => '09171234503']);

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldReceive('send')->andReturn(false);
        });

        $response = $this->post(route('password.forgot.send'), ['identifier' => $user->phone]);

        $response->assertSessionHasErrors('identifier');
    }
}
