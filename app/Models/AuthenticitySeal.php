<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthenticitySeal extends Model
{
    protected $table = 'authenticity_seals';

    protected $fillable = ['product_id', 'qr_code', 'verified_by', 'verified_at', 'notes'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verified_by !== null && $this->verified_at !== null;
    }
}
