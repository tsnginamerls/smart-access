<?php

namespace App\Console\Commands;

use App\Models\HarvestAlert;
use App\Services\UserNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HarvestNotifyCommand extends Command
{
    protected $signature   = 'harvest:notify {--dry-run : Preview without sending anything}';
    protected $description = 'Email (or text, if no email) subscribers whose watched products are now in season';

    public function handle(UserNotifier $notifier): int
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

            $to = $user?->email ?: $user?->phone;
            if (! $to) {
                $this->warn("  Skip #{$alert->id} — user has no email or phone.");
                continue;
            }

            if ($dry) {
                $this->line("  [DRY] → {$to}: \"{$product->name_en}\"");
                $sent++;
                continue;
            }

            $availability = $product->harvestCalendar->where('month', $month)->first()?->availability ?? 'in_season';

            // Email first, SMS if they have no email (UserNotifier), in the
            // buyer's own language — product name included.
            $channel = $notifier->deliver($user, 'harvest', [
                'product' => fn ($t, $locale) => $locale === 'bsy' ? ($product->name_bisaya ?: $product->name_en) : $product->name_en,
                'status'  => fn ($t) => $t($availability === 'limited' ? 'status_limited' : 'status_in_season'),
                'seller'  => $product->seller->business_name ?? 'Smart Market',
            ], [
                'extra' => ['harvest_unsubscribe'],
                'url'   => route('products.show', $product),
                'cta'   => 'cta_view_product',
            ]);

            if ($channel) {
                $alert->update(['notified_at' => now()]);
                $sent++;
                $this->line("  ✓ Sent by {$channel} to {$to} for \"{$product->name_en}\"");
            } else {
                $failed++;
                Log::warning("harvest:notify — could not reach the buyer for alert #{$alert->id}");
                $this->warn("  ✕ Failed → {$to}");
            }
        }

        $this->newLine();
        $this->info("Done. Sent: {$sent}, Failed: {$failed}");

        return self::SUCCESS;
    }
}
