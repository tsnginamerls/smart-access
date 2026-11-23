<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Policies\CartItemPolicy;
use App\Services\SystemConfigService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(CartItem::class, CartItemPolicy::class);

        $this->registerRateLimiters();

        // Every "password" / "new_password" validation rule in the app uses
        // Password::default() (registration, password reset, the buyer/
        // seller profile "change password" forms) so the requirement lives
        // in exactly one place: minimum 8 characters plus at least one
        // letter, one number, and one symbol.
        Password::defaults(fn () => Password::min(8)->letters()->numbers()->symbols());

        // Admin-configurable timezone/SMTP settings, applied onto the runtime
        // config for real HTTP requests only — skipped for console commands
        // (migrate, test, tinker, queue) so e.g. a fresh `migrate` before the
        // site_settings table exists never trips over this, and the test
        // suite isn't affected by whatever's saved in the dev database.
        if (! $this->app->runningInConsole()) {
            SystemConfigService::apply();
        }
    }

    private function registerRateLimiters(): void
    {
        // Login: keyed by the identifier being attempted + IP, so an attacker
        // hammering one account can't lock out every other user on the same IP.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower($request->input('login', '')) . '|' . $request->ip();
            return Limit::perMinute(5)->by($key);
        });

        // Per number and per network: phones on mobile data (and a whole LGU
        // registration drive on one Wi-Fi) share an IP address, so a plain
        // 5-per-IP limit refused real people after a few typos.
        // The live "already registered?" check runs as people type (debounced).
        RateLimiter::for('register-check', fn (Request $request) => Limit::perMinute(40)->by('register-check|' . $request->ip()));

        RateLimiter::for('register', function (Request $request) {
            return [
                Limit::perMinute(6)->by('register|' . $request->ip() . '|' . preg_replace('/\D/', '', (string) $request->input('phone'))),
                Limit::perMinute(30)->by('register|' . $request->ip()),
            ];
        });

        // OTP send costs real money per SMS (Semaphore), so this is limited
        // per phone number (the expensive resource) as well as per IP. Also
        // covers the forgot-password flow's "identifier" field, which can be
        // a phone or an email (the reset-by-email path costs nothing per
        // send, but still needs throttling against spamming someone's inbox).
        RateLimiter::for('otp-send', function (Request $request) {
            $key = self::otpRateLimitKey($request);
            return [
                Limit::perMinutes(5, 3)->by('otp-phone:' . $key),
                Limit::perMinute(10)->by('otp-ip:' . $request->ip()),
            ];
        });

        // OTP verify: the code is only 6 digits, so guessing must be throttled.
        RateLimiter::for('otp-verify', function (Request $request) {
            $key = self::otpRateLimitKey($request);
            return Limit::perMinute(5)->by('otp-verify:' . $key . '|' . $request->ip());
        });

        // Admin 2FA — keyed by the pending login's session (not the request
        // body, which has no phone/email field here) so concurrent admins
        // don't share one bucket.
        RateLimiter::for('admin-2fa-verify', function (Request $request) {
            $key = $request->session()->get('pending_2fa_user_id', 'none') . '|' . $request->ip();
            return Limit::perMinute(5)->by('admin-2fa-verify:' . $key);
        });

        RateLimiter::for('admin-2fa-resend', function (Request $request) {
            $key = $request->session()->get('pending_2fa_user_id', 'none') . '|' . $request->ip();
            return Limit::perMinutes(5, 3)->by('admin-2fa-resend:' . $key);
        });

        // Rider sign-in code — same idea, keyed by the pending rider login.
        RateLimiter::for('rider-code-verify', function (Request $request) {
            $key = $request->session()->get('pending_rider_user_id', 'none') . '|' . $request->ip();
            return Limit::perMinute(5)->by('rider-code-verify:' . $key);
        });

        RateLimiter::for('rider-code-resend', function (Request $request) {
            $key = $request->session()->get('pending_rider_user_id', 'none') . '|' . $request->ip();
            return Limit::perMinutes(5, 3)->by('rider-code-resend:' . $key);
        });
    }

    /**
     * Login-OTP and register-OTP routes send a "phone" field; forgot-password
     * sends an "identifier" that may be a phone OR an email. Digits-only
     * normalization only makes sense for a phone — an email run through it
     * would collapse to an empty string, putting every emailed reset request
     * in one shared bucket, so emails are keyed by their lowercased value
     * instead.
     */
    private static function otpRateLimitKey(Request $request): string
    {
        // OTP sign-in's code step no longer posts the phone (it's kept in the
        // session — WebAuthController::otpSendPost()), so fall back to that,
        // keeping the verify limit per phone rather than only per IP.
        $pending = $request->hasSession() ? (string) $request->session()->get('otp_login.phone', '') : '';
        $value = (string) $request->input('identifier', $request->input('phone', $pending));

        return str_contains($value, '@')
            ? Str::lower($value)
            : preg_replace('/\D/', '', $value);
    }
}

