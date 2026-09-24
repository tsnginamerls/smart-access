<?php

namespace App\Console\Commands;

use App\Mail\StorageAlertMail;
use App\Models\User;
use App\Services\MailNotifier;
use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class R2CheckUsageCommand extends Command
{
    protected $signature   = 'r2:check-usage {--dry-run : Preview without sending an alert}';
    protected $description = 'Check combined Cloudflare R2 storage usage across both buckets and alert when nearing the 10GB free tier';

    // Checked from most to least urgent — the first one the current usage
    // has crossed is the one that gets alerted on.
    private const THRESHOLDS = [100, 90, 80];

    // How long an alert for a given threshold suppresses repeats. 30 days
    // keeps this to roughly one nudge a month rather than one every run.
    private const ALERT_COOLDOWN_DAYS = 30;

    public function handle(SmsService $sms): int
    {
        $freeTierBytes = (int) config('services.alerts.r2_free_tier_bytes', 10_000_000_000);

        try {
            $bytes = $this->bucketBytes('r2') + $this->bucketBytes('r2_private');
        } catch (Throwable $e) {
            // A transient R2/network hiccup shouldn't fail loudly every run
            // (this fires hourly) — log it and just skip this cycle, the
            // same "never break the caller" posture as SmsService/MailNotifier.
            Log::warning('r2:check-usage — could not read bucket usage: ' . $e->getMessage());
            $this->warn('Could not read R2 usage this run: ' . $e->getMessage());
            return self::SUCCESS;
        }

        $percent = ($bytes / $freeTierBytes) * 100;

        $this->info(sprintf('R2 usage: %s (%.1f%% of the 10GB free tier)', $this->formatBytes($bytes), $percent));

        $threshold = $this->highestCrossedThreshold($percent);

        if ($threshold === null) {
            return self::SUCCESS;
        }

        $cacheKey = "r2-alert:{$threshold}";

        if (Cache::has($cacheKey)) {
            $this->line("Already alerted for the {$threshold}% threshold within the last " . self::ALERT_COOLDOWN_DAYS . ' days — skipping.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->line("[DRY] Would alert: {$threshold}% threshold crossed.");
            return self::SUCCESS;
        }

        $this->sendAlert($sms, $threshold, $bytes, $percent);

        Cache::put($cacheKey, true, now()->addDays(self::ALERT_COOLDOWN_DAYS));

        // A fresh, more urgent alert shouldn't be suppressed by a lower
        // threshold's cooldown that already fired earlier this cycle.
        foreach (self::THRESHOLDS as $lower) {
            if ($lower < $threshold) {
                Cache::forget("r2-alert:{$lower}");
            }
        }

        $this->info("Alert sent for the {$threshold}% threshold.");

        return self::SUCCESS;
    }

    private function highestCrossedThreshold(float $percent): ?int
    {
        foreach (self::THRESHOLDS as $threshold) {
            if ($percent >= $threshold) {
                return $threshold;
            }
        }

        return null;
    }

    private function bucketBytes(string $disk): int
    {
        $total = 0;

        foreach (Storage::disk($disk)->listContents('', true) as $item) {
            if ($item->isFile()) {
                $total += $item->fileSize();
            }
        }

        return $total;
    }

    private function sendAlert(SmsService $sms, int $threshold, int $bytes, float $percent): void
    {
        $admin = User::where('role', 'admin')->first();
        $phone = config('services.alerts.admin_phone') ?: $admin?->phone;
        $email = config('services.alerts.admin_email') ?: $admin?->email;

        $message = sprintf(
            'Smart Market: Cloudflare R2 storage is at %.0f%% of the 10GB free tier (%s used). Check your Cloudflare dashboard soon.',
            $percent,
            $this->formatBytes($bytes)
        );

        if ($phone && $sms->send($phone, $message)) {
            $this->line("  SMS sent to {$phone}");
        }

        if ($email) {
            MailNotifier::send($email, new StorageAlertMail($threshold, $bytes, $percent));
            $this->line("  Email sent to {$email}");
        }
    }

    private function formatBytes(int $bytes): string
    {
        return number_format($bytes / 1_000_000_000, 2) . ' GB';
    }
}
