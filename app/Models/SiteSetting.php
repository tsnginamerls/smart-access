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
        'feedback_restore_reviews',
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
    ];

    private const CACHE_KEY = 'site_settings';

    public static function current(): self
    {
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
                'site_name' => 'Smart Market',
                'tagline'   => 'Surigao del Sur',
            ])->fresh()->getAttributes();
        });

        $model = new static();
        $model->setRawAttributes($attributes, true);
        $model->exists = true;

        return $model;
    }

    public function logoUrl(): ?string
    {
        return storage_url($this->logo_path);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }
}
