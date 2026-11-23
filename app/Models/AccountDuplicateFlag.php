<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "This account may be the same person as that one" — raised by
 * App\Services\DuplicateAccountDetector for the admin to check. Resolving it
 * ("not a duplicate") keeps the row, so the same pair isn't flagged again.
 */
class AccountDuplicateFlag extends Model
{
    public const REASONS = [
        'same_id_number' => 'Same government ID number',
        'same_id_photo' => 'Identical ID photo file',
        'same_selfie' => 'Identical selfie file',
        'same_face' => 'Same face in selfie',
        'same_name_town' => 'Same name and town',
        'same_name' => 'Same full name (registered as a different person)',
        'same_email_inbox' => 'Same email inbox',
        'same_phone' => 'Same phone number',
        'same_business' => 'Same stall name in the same town',
    ];

    protected $fillable = ['user_id', 'matched_user_id', 'reason', 'detail', 'score', 'resolved_at', 'resolved_by'];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function matchedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_user_id')->withTrashed();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function label(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst(str_replace('_', ' ', $this->reason));
    }

    public function scopeOpen($query)
    {
        return $query->whereNull('resolved_at');
    }
}
