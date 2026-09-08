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
        $attributes = Cache::rememberForever(self::CACHE_KEY, function () {
            return static::query()->firstOrCreate(['id' => 1], [
                'site_name' => 'Smart Market',
                'tagline'   => 'Surigao del Sur',
            ])->getAttributes();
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
