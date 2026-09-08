<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Policies\CartItemPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(CartItem::class, CartItemPolicy::class);

        $this->registerRateLimiters();
    }

    private function registerRateLimiters(): void
    {
        // Login: keyed by the identifier being attempted + IP, so an attacker
        // hammering one account can't lock out every other user on the same IP.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower($request->input('login', '')) . '|' . $request->ip();
            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // OTP send costs real money per SMS (Semaphore), so this is limited
        // per phone number (the expensive resource) as well as per IP.
        RateLimiter::for('otp-send', function (Request $request) {
            $phone = preg_replace('/\D/', '', (string) $request->input('phone', ''));
            return [
                Limit::perMinutes(5, 3)->by('otp-phone:' . $phone),
                Limit::perMinute(10)->by('otp-ip:' . $request->ip()),
            ];
        });

        // OTP verify: the code is only 6 digits, so guessing must be throttled.
        RateLimiter::for('otp-verify', function (Request $request) {
            $phone = preg_replace('/\D/', '', (string) $request->input('phone', ''));
            return Limit::perMinute(5)->by('otp-verify:' . $phone . '|' . $request->ip());
        });
    }
}

