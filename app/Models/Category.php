<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name_en', 'name_fil', 'name_bisaya', 'slug', 'icon', 'type', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** Alphabetical, with the catch-all "Others" always last. */
    public function scopeOrdered($query)
    {
        return $query->orderByRaw("CASE WHEN slug = 'others' THEN 1 ELSE 0 END")->orderBy('name_en');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Name in the visitor's language (Bisaya / Filipino / English), English when that translation is blank. */
    public function getLocalizedNameAttribute(): string
    {
        $name = match (app()->getLocale()) {
            'fil' => $this->name_fil,
            'bsy' => $this->name_bisaya,
            default => $this->name_en,
        };

        return filled($name) ? $name : (string) $this->name_en;
    }
}
