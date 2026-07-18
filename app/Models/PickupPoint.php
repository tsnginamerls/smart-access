<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PickupPoint extends Model
{
    protected $fillable = [
        'name', 'address', 'barangay_id', 'contact_person', 'contact_phone', 'schedule', 'active',
    ];

    protected function casts(): array
    {
        return [
            'schedule' => 'array',
            'active' => 'boolean',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
