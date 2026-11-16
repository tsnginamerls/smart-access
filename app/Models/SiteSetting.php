<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = [
        'site_name', 'tagline', 'logo_path',
        'footer_text', 'show_version', 'timezone',
        'maintenance_mode', 'maintenance_message',
        'login_max_attempts', 'login_lockout_minutes',
        'admin_2fa_enabled',
        // Marketplace rules (panel revision): commission, seller reputation, listing review.
        'commission_rate', 'reputation_offset_reviews', 'reputation_strike_limit', 'listing_review_enabled',
        'feedback_restore_reviews', 'feedback_mode', 'feedback_auto_return_days',
        'reputation_negative_max_rating', 'reputation_first_sanction', 'reputation_repeat_sanction', 'reputation_suspend_days',
    ];

    protected $casts = [
        'show_version'      => 'boolean',
        'maintenance_mode'  => 'boolean',
        'admin_2fa_enabled' => 'boolean',
        'commission_rate'   => 'decimal:2',
        'reputation_offset_reviews' => 'integer',
        'reputation_strike_limit'   => 'integer',
        'listing_review_enabled'    => 'boolean',
        'feedback_restore_reviews'  => 'integer',
        'feedback_auto_return_days' => 'integer',
        'reputation_negative_max_rating' => 'integer',
        'reputation_suspend_days'   => 'integer',
    ];

    private const CACHE_KEY = 'site_settings';

    /**
     * Read once per request: layouts, middleware and views ask for the
     * settings dozens of times, and in production every cache read is a
     * database query (CACHE_STORE=database) — this kept that to one. A
     * long-running process (queue worker) re-reads after MEMO_SECONDS.
     */
    private const MEMO_SECONDS = 30;

    private static ?array $memo = null;

    private static float $memoAt = 0;

    public static function current(): self
    {
        if (self::$memo !== null && microtime(true) - self::$memoAt < self::MEMO_SECONDS) {
            return self::hydrate(self::$memo);
        }

        // Cache only the plain attribute array (not the Eloquent object itself) —
        // caching model instances directly is fragile across cache serializers.
        //
        // NOTE: this deliberately does NOT use firstOrCreate(['id' => 1], ...).
        // 'id' isn't fillable, so create() silently dropped it and every
        // cache-cold call (a deploy, a cache:clear, or simply the saved()
        // hook below forgetting the key right after an update) inserted a
        // brand new row instead of reusing the real one — the previous
        // update looked like it worked, then the very next page load read
        // back a freshly-created blank row and it appeared to "revert."
        // Fetching the first existing row (whatever its id) and only
        // creating one if the table is truly empty makes this self-healing.
        $attributes = Cache::rememberForever(self::CACHE_KEY, function () {
            $existing = static::query()->oldest('id')->first();

            if ($existing) {
                return $existing->getAttributes();
            }

            // ->fresh() after create(): Eloquent's create() only returns the
            // attributes we explicitly passed in (plus the new id) — it does
            // NOT reload DB-computed column defaults (show_version,
            // login_max_attempts, timezone, etc. all rely on their migration
            // ->default(...)). Without re-fetching, those come back null in
            // PHP even though the DB row itself has the real default value,
            // which then blows up any typed property expecting a bool/int.
            return static::query()->create([
                'site_name' => 'SariLikha',
                'tagline'   => 'Surigao del Sur',
            ])->fresh()->getAttributes();
        });

        self::$memo = $attributes;
        self::$memoAt = microtime(true);

        return self::hydrate($attributes);
    }

    /** A fresh instance each time, so a caller changing it never affects the next caller. */
    private static function hydrate(array $attributes): self
    {
        $model = new static();
        $model->setRawAttributes($attributes, true);
        $model->exists = true;

        return $model;
    }

    /** Forget the per-request copy (after a save, or between tests). */
    public static function flushMemo(): void
    {
        self::$memo = null;
    }

    public function logoUrl(): ?string
    {
        return storage_url($this->logo_path);
    }

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget(self::CACHE_KEY);
            self::flushMemo();
        });
    }
}
