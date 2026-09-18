<?php

namespace App\Console\Commands;

use App\Models\HarvestAlert;
use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HarvestNotifyCommand extends Command
{
    protected $signature   = 'harvest:notify {--dry-run : Preview without sending SMS}';
    protected $description = 'Send SMS alerts to subscribers whose watched products are now in season';

    public function handle(SmsService $sms): int
    {
        $month = now()->month;
        $dry   = $this->option('dry-run');

        // Find alerts for products that are in season this month and haven't
        // already been notified THIS month — notified_at only guards against
        // re-sending on every daily run within the same season, not forever,
        // so a subscription still fires again next year (or any later month
        // the product comes back into season).
        $startOfMonth = now()->startOfMonth();
        $alerts = HarvestAlert::with(['product.seller', 'product.harvestCalendar', 'user'])
            ->where(fn ($q) => $q->whereNull('notified_at')->orWhere('notified_at', '<', $startOfMonth))
            ->whereHas('product', fn ($q) => $q->where('active', true))
            ->whereHas('product.harvestCalendar', function ($q) use ($month) {
                $q->where('month', $month)
                  ->whereIn('availability', ['in_season', 'limited']);
            })
            ->get();

        if ($alerts->isEmpty()) {
            $this->info('No pending harvest alerts for month ' . $month . '.');
            return self::SUCCESS;
        }

        $this->info("Sending {$alerts->count()} harvest alert(s) for month {$month}…");

        $sent   = 0;
        $failed = 0;

        foreach ($alerts as $alert) {
            $product = $alert->product;
            $user    = $alert->user;

            if (! $user?->phone) {
                $this->warn("  Skip #{$alert->id} — user has no phone.");
                continue;
            }

            $availability   = $product->harvestCalendar->where('month', $month)->first()?->availability ?? 'in_season';
            $label          = $availability === 'limited' ? 'LIMITED availability' : 'NOW IN SEASON';
            $sellerName     = $product->seller->business_name ?? 'your local farmer';

            $message = "Smart Market: {$product->name_en} is {$label} this month! "
                     . "Visit Smart Market to order fresh from {$sellerName}. "
                     . "Reply STOP to unsubscribe.";

            if ($dry) {
                $this->line("  [DRY] → {$user->phone}: {$message}");
                $sent++;
                continue;
            }

            $ok = $sms->send($user->phone, $message);

            if ($ok) {
                $alert->update(['notified_at' => now()]);
                $sent++;
                $this->line("  ✓ Sent to {$user->phone} for \"{$product->name_en}\"");
            } else {
                $failed++;
                Log::warning("harvest:notify — SMS failed for alert #{$alert->id}");
                $this->warn("  ✕ Failed → {$user->phone}");
            }
        }

        $this->newLine();
        $this->info("Done. Sent: {$sent}, Failed: {$failed}");

        return self::SUCCESS;
    }
}
