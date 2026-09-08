<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = ['site_name', 'tagline', 'logo_path'];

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

            return ($existing ?? static::query()->create([
                'site_name' => 'Smart Market',
                'tagline'   => 'Surigao del Sur',
            ]))->getAttributes();
        });

        $model = new static();
        $model->setRawAttributes($attributes, true);
        $model->exists = true;

        return $model;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }
}
