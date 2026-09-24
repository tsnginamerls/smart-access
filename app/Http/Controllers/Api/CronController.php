<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class CronController extends Controller
{
    // Render's free plan has no built-in cron/scheduled-task primitive, so
    // Laravel's own scheduler (routes/console.php) never actually runs in
    // production unless something external calls `php artisan schedule:run`
    // on a timer. This route is that trigger point — point a free external
    // pinger (cron-job.org, UptimeRobot, etc.) at it every 15-30 minutes.
    // Secret is a query/header value, not a Laravel auth guard, since the
    // caller isn't a logged-in user — it's an outside service.
    public function runScheduler(Request $request): JsonResponse
    {
        $secret = config('services.cron.secret');

        if (! $secret || ! hash_equals($secret, (string) $request->header('X-Cron-Secret', $request->query('secret', '')))) {
            Log::warning('cron:run-scheduler — rejected request with invalid or missing secret.');
            abort(403);
        }

        Artisan::call('schedule:run');

        return response()->json(['ok' => true, 'output' => Artisan::output()]);
    }
}
