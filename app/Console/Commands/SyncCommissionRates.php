<?php

namespace App\Console\Commands;

use App\Services\Commission;
use Illuminate\Console\Command;

/**
 * Keeps site_settings.commission_rate and sellers.commission_rate equal to
 * the rate in effect today, so a rate an admin scheduled for a future date
 * shows up there on that date. New orders read the dated rows directly
 * (Commission::snapshot), so this is only for display and older code.
 */
class SyncCommissionRates extends Command
{
    protected $signature = 'commission:sync-rates';

    protected $description = 'Copy the commission rates in effect today onto the settings and seller records';

    public function handle(): int
    {
        Commission::syncLegacyColumns();
        $this->info('Commission rates in effect today: default ' . Commission::defaultRate() . '%.');

        return self::SUCCESS;
    }
}
