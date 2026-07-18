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

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function getLocalizedNameAttribute(): string
    {
        $locale = app()->getLocale();
        return match ($locale) {
            'fil' => $this->name_fil ?? $this->name_en,
            'bsy' => $this->name_bisaya ?? $this->name_en,
            default => $this->name_en,
        };
    }
}
