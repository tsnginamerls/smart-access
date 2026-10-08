<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily 8 AM: alert sellers with low stock (≤5 units)
Schedule::command('stock:alert --threshold=5')->dailyAt('08:00');

// Harvest alerts: runs on every scheduler tick, not dailyAt()/hourly(). In
// production the scheduler only runs when an outside pinger calls
// /api/cron/run-scheduler every 15-30 min, which won't land on one exact
// minute. Safe to repeat: harvest:notify texts each subscriber at most once
// per product per month (notified_at). Only 7am-8pm Philippine time, so
// nobody gets a harvest text in the middle of the night.
Schedule::command('harvest:notify')->everyMinute()->between('7:00', '20:00')->timezone('Asia/Manila');

// Every minute: delivery orders that became ready while no rider was
// available get one automatically (the system picks the rider — see
// RiderAssignmentService::assignWaitingOrders()). Cheap when nothing waits.
Schedule::command('deliveries:assign-riders')->everyMinute()->withoutOverlapping();

// Hourly: check combined Cloudflare R2 usage against the 10GB free tier.
// Safe to run this often — it only actually sends anything once it crosses
// a threshold, and won't repeat the same threshold for 30 days (see
// R2CheckUsageCommand). Hourly rather than daily because, unlike the two
// jobs above, an external trigger (see routes/api.php's
// POST /api/cron/run-scheduler — Render's free plan has no cron of its
// own) may not land on the exact same minute every day, and this command
// is cheap and idempotent enough that missing one run doesn't matter.
Schedule::command('r2:check-usage')->hourly();
