<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SystemHealthService
{
    /**
     * Run every health check and return them as a flat list, most important first.
     * Never throws — every check catches its own failures so one bad check
     * (e.g. a dead DB connection) can't take the whole page down.
     */
    public static function checks(): array
    {
        return [
            self::environment(),
            self::database(),
            self::cache(),
            self::queue(),
            self::migrations(),
            self::storage(),
            self::disk(),
            self::mailService(),
            self::smsService(),
            self::paymentService(),
        ];
    }

    public static function overallStatus(array $checks): string
    {
        if (collect($checks)->contains('status', 'error')) return 'error';
        if (collect($checks)->contains('status', 'warning')) return 'warning';
        return 'ok';
    }

    private static function environment(): array
    {
        $env = config('app.env');
        $debug = config('app.debug');
        $dangerous = $env === 'production' && $debug === true;

        return [
            'label'  => 'Environment',
            'status' => $dangerous ? 'error' : 'ok',
            'detail' => $dangerous
                ? "APP_ENV=production with APP_DEBUG=true — stack traces and .env values are exposed to visitors. Fix this immediately."
                : "APP_ENV={$env}, APP_DEBUG=" . ($debug ? 'true' : 'false') . ', Laravel ' . app()->version() . ', PHP ' . PHP_VERSION,
        ];
    }

    private static function database(): array
    {
        try {
            $start = microtime(true);
            DB::select('select 1');
            $ms = round((microtime(true) - $start) * 1000, 1);

            return [
                'label'  => 'Database',
                'status' => 'ok',
                'detail' => ucfirst(DB::connection()->getDriverName()) . " connection OK ({$ms} ms)",
            ];
        } catch (\Throwable $e) {
            return [
                'label'  => 'Database',
                'status' => 'error',
                'detail' => 'Connection failed: ' . $e->getMessage(),
            ];
        }
    }

    private static function cache(): array
    {
        try {
            $key = '_health_check_' . Str::random(8);
            $start = microtime(true);
            Cache::put($key, true, 10);
            $ok = Cache::get($key) === true;
            Cache::forget($key);
            $ms = round((microtime(true) - $start) * 1000, 1);

            return [
                'label'  => 'Cache',
                'status' => $ok ? 'ok' : 'error',
                'detail' => $ok
                    ? config('cache.default') . " driver — write/read OK ({$ms} ms)"
                    : config('cache.default') . ' driver — wrote a value but could not read it back',
            ];
        } catch (\Throwable $e) {
            return [
                'label'  => 'Cache',
                'status' => 'error',
                'detail' => 'Cache check failed: ' . $e->getMessage(),
            ];
        }
    }

    private static function queue(): array
    {
        $conn = config('queue.default');

        if ($conn === 'sync') {
            return [
                'label'  => 'Queue',
                'status' => 'warning',
                'detail' => 'Using the "sync" driver — jobs run inline immediately instead of in the background. Fine for a demo, not for production.',
            ];
        }

        try {
            if ($conn === 'database') {
                $pending = DB::table('jobs')->count();
                $failed = DB::table('failed_jobs')->count();

                return [
                    'label'  => 'Queue',
                    'status' => $failed > 0 ? 'warning' : 'ok',
                    'detail' => "{$conn} driver — {$pending} pending, {$failed} failed job(s).",
                ];
            }

            return [
                'label'  => 'Queue',
                'status' => 'ok',
                'detail' => "{$conn} driver configured.",
            ];
        } catch (\Throwable $e) {
            return [
                'label'  => 'Queue',
                'status' => 'warning',
                'detail' => "Could not inspect the {$conn} queue: " . $e->getMessage(),
            ];
        }
    }

    private static function migrations(): array
    {
        try {
            $files = collect(File::files(database_path('migrations')))
                ->map(fn ($f) => str_replace('.php', '', $f->getFilename()));

            $ran = collect(DB::table('migrations')->pluck('migration'));
            $pending = $files->diff($ran)->sort()->values();

            return [
                'label'  => 'Migrations',
                'status' => $pending->isEmpty() ? 'ok' : 'warning',
                'detail' => $pending->isEmpty()
                    ? "All {$files->count()} migrations have run."
                    : $pending->count() . ' pending: ' . $pending->take(3)->implode(', ') . ($pending->count() > 3 ? ' …' : ''),
            ];
        } catch (\Throwable $e) {
            return [
                'label'  => 'Migrations',
                'status' => 'error',
                'detail' => 'Could not check migration status: ' . $e->getMessage(),
            ];
        }
    }

    private static function storage(): array
    {
        $linked = file_exists(public_path('storage'));
        $writable = is_writable(storage_path('app'));
        $logsWritable = is_writable(storage_path('logs'));

        $ok = $linked && $writable && $logsWritable;

        $issues = array_filter([
            ! $linked ? 'public/storage symlink missing (run php artisan storage:link)' : null,
            ! $writable ? 'storage/app is not writable' : null,
            ! $logsWritable ? 'storage/logs is not writable' : null,
        ]);

        return [
            'label'  => 'Storage',
            'status' => $ok ? 'ok' : 'error',
            'detail' => $ok ? 'Storage symlink present and writable.' : implode('; ', $issues),
        ];
    }

    private static function disk(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        if ($free === false || $total === false || $total === 0) {
            return ['label' => 'Disk Space', 'status' => 'warning', 'detail' => 'Could not read disk usage on this host.'];
        }

        $usedPct = round((($total - $free) / $total) * 100, 1);
        $freeGb = round($free / 1_073_741_824, 1);

        return [
            'label'  => 'Disk Space',
            'status' => $usedPct >= 90 ? 'error' : ($usedPct >= 75 ? 'warning' : 'ok'),
            'detail' => "{$usedPct}% used — {$freeGb} GB free",
        ];
    }

    /**
     * Mail is what delivers admin 2FA and password-reset codes, so problems
     * here should be visible BEFORE an admin is locked out.
     */
    private static function mailService(): array
    {
        $mailer = (string) config('mail.default');
        $from   = (string) config('mail.from.address');
        $last   = CodeMailer::lastResult();

        $configured = match ($mailer) {
            'resend' => filled(config('services.resend.key')),
            'smtp'   => filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')),
            default  => false,
        };

        $sender = str_ends_with($from, '@resend.dev')
            ? "{$from} (Resend test sender — only delivers to the Resend account's own email; verify your domain in Resend)"
            : ($from ?: 'no MAIL_FROM_ADDRESS');

        $lastText = $last
            ? 'Last send (' . $last['context'] . ', ' . \Illuminate\Support\Carbon::parse($last['at'])->diffForHumans() . '): '
                . ($last['ok'] ? 'delivered to the mail service.' : 'FAILED — ' . ($last['error'] ?? 'unknown error'))
            : 'No email sent since the last restart.';

        $status = match (true) {
            ! $configured                          => 'error',
            $last && ! $last['ok']                 => 'error',
            str_ends_with($from, '@resend.dev')    => 'warning',
            default                                => 'ok',
        };

        return [
            'label'  => 'Email (' . $mailer . ')',
            'status' => $status,
            'detail' => ($configured ? '' : 'Not configured — admin 2FA and password-reset emails cannot be sent. ')
                . "Sender: {$sender}. {$lastText}",
        ];
    }

    private static function smsService(): array
    {
        $driver = \App\Services\SmsService::driver();
        $configured = \App\Services\SmsService::isConfigured();
        $sender = trim((string) config('services.semaphore.sender'), " \"'");

        $ok = $driver === \App\Services\SmsService::DRIVER_TEXTBEE
            ? 'textbee key configured — texts are sent by the linked Android phone, from its own number (keep it on, online and loaded).'
            : ($sender !== ''
                ? "API key configured — SMS sends as \"{$sender}\" (this sender name must be approved in Semaphore, or every text is rejected)."
                : "API key configured — no SEMAPHORE_SENDER_NAME set; Semaphore only sends once your account has an approved sender name.");
        $missing = $driver === \App\Services\SmsService::DRIVER_TEXTBEE ? 'TEXTBEE_API_KEY' : 'SEMAPHORE_API_KEY';

        return [
            'label'  => $driver === \App\Services\SmsService::DRIVER_TEXTBEE ? 'SMS (textbee)' : 'SMS (Semaphore)',
            'status' => $configured ? 'ok' : 'warning',
            'detail' => $configured
                ? $ok
                : (app()->isProduction()
                    ? "No {$missing} set — SMS sign-in and phone password resets cannot send codes."
                    : "No {$missing} set — local dev shows OTP codes on screen instead of texting them."),
        ];
    }

    private static function paymentService(): array
    {
        $secret = config('services.paymongo.secret_key');
        $public = config('services.paymongo.public_key');

        if (empty($secret) || empty($public)) {
            return [
                'label'  => 'Payments (PayMongo)',
                'status' => 'warning',
                'detail' => 'PayMongo keys not configured — payments cannot be processed.',
            ];
        }

        $isLive = str_starts_with($secret, 'sk_live_') || str_starts_with($public, 'pk_live_');

        return [
            'label'  => 'Payments (PayMongo)',
            'status' => $isLive ? 'ok' : 'warning',
            'detail' => $isLive
                ? 'Live keys configured — real payments will be charged.'
                : 'Sandbox/test keys configured — no real money moves yet.',
        ];
    }
}
