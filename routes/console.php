<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily 8 AM: alert sellers with low stock (≤5 units)
Schedule::command('stock:alert --threshold=5')->dailyAt('08:00');

// Daily 7 AM: SMS buyers whose subscribed products are in season this month
Schedule::command('harvest:notify')->dailyAt('07:00');

// Hourly: check combined Cloudflare R2 usage against the 10GB free tier.
// Safe to run this often — it only actually sends anything once it crosses
// a threshold, and won't repeat the same threshold for 30 days (see
// R2CheckUsageCommand). Hourly rather than daily because, unlike the two
// jobs above, an external trigger (see routes/api.php's
// POST /api/cron/run-scheduler — Render's free plan has no cron of its
// own) may not land on the exact same minute every day, and this command
// is cheap and idempotent enough that missing one run doesn't matter.
Schedule::command('r2:check-usage')->hourly();
