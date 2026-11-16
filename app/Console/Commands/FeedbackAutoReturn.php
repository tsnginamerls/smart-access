<?php

namespace App\Console\Commands;

use App\Services\ProductFeedback;
use Illuminate\Console\Command;

/**
 * Brings back products that a bad review has kept hidden for the waiting
 * period (site_settings.feedback_auto_return_days), on probation. Products
 * a bad review hid *during* probation stay hidden until the admin decides.
 * Does nothing when the period is 0 or the mode is "warn".
 */
class FeedbackAutoReturn extends Command
{
    protected $signature = 'products:feedback-auto-return';

    protected $description = 'Return products hidden by a bad review after the waiting period, on probation';

    public function handle(): int
    {
        $count = ProductFeedback::autoReturnDue();
        $this->info("{$count} product(s) returned on probation.");

        return self::SUCCESS;
    }
}
