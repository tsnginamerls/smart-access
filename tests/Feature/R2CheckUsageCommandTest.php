<?php

namespace Tests\Feature;

use App\Mail\StorageAlertMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class R2CheckUsageCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('r2');
        Storage::fake('r2_private');
        Cache::flush();

        // A tiny fake "free tier" so tests can cross thresholds with a few
        // bytes of fake file content instead of writing real gigabytes.
        config(['services.alerts.r2_free_tier_bytes' => 1000]);
    }

    public function test_no_alert_below_the_lowest_threshold(): void
    {
        User::factory()->create(['role' => 'admin', 'phone' => '09171234567', 'email' => 'admin@smartmarket.ph']);
        Mail::fake();

        Storage::disk('r2')->put('small.jpg', str_repeat('a', 500)); // 50%

        $this->artisan('r2:check-usage')->assertExitCode(0);

        Mail::assertNothingQueued();
    }

    public function test_alerts_once_a_threshold_is_crossed(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '09171234567', 'email' => 'admin@smartmarket.ph']);
        Mail::fake();

        Storage::disk('r2')->put('big.bin', str_repeat('a', 800)); // 80%
        Storage::disk('r2_private')->put('big2.bin', str_repeat('a', 50)); // +5%

        $this->artisan('r2:check-usage')->assertExitCode(0);

        Mail::assertQueued(StorageAlertMail::class, function ($mail) use ($admin) {
            return $mail->hasTo($admin->email) && $mail->threshold === 80;
        });
    }

    public function test_does_not_repeat_the_same_threshold_alert_within_the_cooldown(): void
    {
        User::factory()->create(['role' => 'admin', 'phone' => '09171234567', 'email' => 'admin@smartmarket.ph']);
        Mail::fake();

        Storage::disk('r2')->put('big.bin', str_repeat('a', 850)); // 85%

        $this->artisan('r2:check-usage')->assertExitCode(0);
        Mail::assertQueuedCount(1);

        // Running it again immediately, usage unchanged, should not re-send.
        $this->artisan('r2:check-usage')->assertExitCode(0);
        Mail::assertQueuedCount(1);
    }

    public function test_dry_run_does_not_send_anything(): void
    {
        User::factory()->create(['role' => 'admin', 'phone' => '09171234567', 'email' => 'admin@smartmarket.ph']);
        Mail::fake();

        Storage::disk('r2')->put('big.bin', str_repeat('a', 950)); // 95%

        $this->artisan('r2:check-usage --dry-run')->assertExitCode(0);

        Mail::assertNothingQueued();
    }

    public function test_falls_back_to_env_configured_contact_when_set(): void
    {
        config(['services.alerts.admin_email' => 'owner@example.com']);
        // No admin user at all — env config should still work on its own.
        Mail::fake();

        Storage::disk('r2')->put('big.bin', str_repeat('a', 850)); // 85%

        $this->artisan('r2:check-usage')->assertExitCode(0);

        Mail::assertQueued(StorageAlertMail::class, fn ($mail) => $mail->hasTo('owner@example.com'));
    }

    public function test_a_higher_threshold_alert_is_not_suppressed_by_a_lower_ones_cooldown(): void
    {
        User::factory()->create(['role' => 'admin', 'phone' => '09171234567', 'email' => 'admin@smartmarket.ph']);
        Mail::fake();

        Storage::disk('r2')->put('big.bin', str_repeat('a', 800)); // 80%
        $this->artisan('r2:check-usage')->assertExitCode(0);
        Mail::assertQueued(StorageAlertMail::class, fn ($mail) => $mail->threshold === 80);

        // Usage grows past the next threshold — should alert again even
        // though the 80% alert is still within its own cooldown.
        Storage::disk('r2')->put('bigger.bin', str_repeat('a', 150)); // total 95%
        $this->artisan('r2:check-usage')->assertExitCode(0);
        Mail::assertQueued(StorageAlertMail::class, fn ($mail) => $mail->threshold === 90);

        Mail::assertQueuedCount(2);
    }
}
