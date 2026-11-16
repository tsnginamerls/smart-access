<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily 8 AM: alert sellers with low stock (≤5 units)
Schedule::command('stock:alert --threshold=5')->dailyAt('08:00');

// Harvest alerts: runs on every scheduler tick, not dailyAt()/hourly(), so it
// also works when the scheduler is triggered irregularly (the fallback
// POST /api/cron/run-scheduler route). In the Docker image the scheduler
// runs every minute inside the container (docker/supervisord.conf). Safe to
// repeat: harvest:notify texts each subscriber at most once per product per
// month (notified_at). Only 7am-8pm Philippine time, so nobody gets a
// harvest text in the middle of the night.
Schedule::command('harvest:notify')->everyMinute()->between('7:00', '20:00')->timezone('Asia/Manila');

// Every minute: delivery orders that became ready while no rider was
// available get one automatically (the system picks the rider — see
// RiderAssignmentService::assignWaitingOrders()). Cheap when nothing waits.
Schedule::command('deliveries:assign-riders')->everyMinute()->withoutOverlapping();

// Hourly: check combined Cloudflare R2 usage against the 10GB free tier.
// Safe to run this often — it only actually sends anything once it crosses
// a threshold, and won't repeat the same threshold for 30 days (see
// R2CheckUsageCommand). Hourly rather than daily because an irregular
// trigger (the fallback cron route) may not land on the same minute every
// day. Only when uploads actually live on R2 — with local storage (e.g. a
// Railway volume) there's no bucket to measure.
Schedule::command('r2:check-usage')->hourly()
    ->when(fn () => config('filesystems.public_disk') === 'r2');

// Nightly 2 AM (Philippine time): automatic database backup, keeping the 7
// newest (RunDatabaseBackup). Admin → Backups lists them for download.
Schedule::command('backup:run --keep=' . \App\Livewire\AdminBackups::KEEP_AUTOMATIC)->dailyAt('02:00')->timezone('Asia/Manila')->withoutOverlapping();

// Nightly 3 AM: delete live face scan step photos 90 days after the ID was
// approved, or once the account was removed (PurgeLivenessFrames).
Schedule::command('identity:purge-liveness-frames')->dailyAt('03:00')->timezone('Asia/Manila')->withoutOverlapping();

// Just after midnight: a commission rate scheduled for today reaches the
// settings/seller records (new orders already read the dated rates).
Schedule::command('commission:sync-rates')->dailyAt('00:05')->timezone('Asia/Manila');

// Hourly: products hidden by a bad review come back on probation after the
// waiting period set on Admin -> Reviews (ProductFeedback::autoReturnDue).
Schedule::command('products:feedback-auto-return')->hourly()->withoutOverlapping();
