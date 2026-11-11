<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One published version of the Seller Terms and Conditions (App\Services\SellerTerms). */
class TermsVersion extends Model
{
    protected $fillable = ['version', 'body_en', 'body_bsy', 'change_note', 'published_by', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
