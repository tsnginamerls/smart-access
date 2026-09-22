<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Configurable brute-force lockout: after N consecutive failed attempts for
 * an identifier+IP pair, that pair is locked out for M minutes. N and M are
 * admin-configurable (SiteSetting::login_max_attempts/login_lockout_minutes).
 *
 * This is separate from (and in addition to) the fixed 5/minute RateLimiter
 * already registered for the 'login' route in AppServiceProvider — that one
 * is a flat request-rate cap; this one is the "account gets locked out"
 * behavior an admin can see and tune in System Settings.
 */
class LoginLockoutService
{
    private function key(string $identifier, string $ip): string
    {
        return 'login_lockout:' . strtolower($identifier) . '|' . $ip;
    }

    public function isLockedOut(string $identifier, string $ip): bool
    {
        return Cache::has($this->key($identifier, $ip) . ':locked');
    }

    public function minutesRemaining(string $identifier, string $ip): int
    {
        $expiresAt = Cache::get($this->key($identifier, $ip) . ':locked');

        if (! $expiresAt) {
            return 0;
        }

        return max(1, now()->diffInMinutes($expiresAt, false) + 1);
    }

    /**
     * @return bool true if this failure just triggered a new lockout.
     */
    public function recordFailure(string $identifier, string $ip): bool
    {
        $settings = SiteSetting::current();
        $maxAttempts = $settings->login_max_attempts ?: 5;
        $lockoutMinutes = $settings->login_lockout_minutes ?: 15;

        $attemptsKey = $this->key($identifier, $ip) . ':attempts';
        $attempts = (int) Cache::get($attemptsKey, 0) + 1;
        Cache::put($attemptsKey, $attempts, now()->addMinutes($lockoutMinutes));

        if ($attempts >= $maxAttempts) {
            $lockedUntil = now()->addMinutes($lockoutMinutes);
            Cache::put($this->key($identifier, $ip) . ':locked', $lockedUntil, $lockedUntil);
            Cache::forget($attemptsKey);
            return true;
        }

        return false;
    }

    public function clear(string $identifier, string $ip): void
    {
        Cache::forget($this->key($identifier, $ip) . ':attempts');
        Cache::forget($this->key($identifier, $ip) . ':locked');
    }
}
