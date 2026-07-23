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

// Monthly on the 1st: aggregate completed-order data into impact_stats
Schedule::command('impact:aggregate')->monthlyOn(1, '00:30');
