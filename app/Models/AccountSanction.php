<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in an account's moderation history: a warning, suspension, ban,
 * removal, reinstatement, or a selling restriction (automatic ones come from
 * SellerReputation). Written only by App\Services\AccountModeration.
 */
class AccountSanction extends Model
{
    public const ACTIONS = [
        'warning', 'suspend', 'ban', 'remove', 'reinstate', 'restore',
        'restrict_selling', 'lift_selling_restriction',
    ];

    protected $fillable = ['user_id', 'action', 'violation', 'reason', 'until', 'admin_id', 'automatic'];

    protected function casts(): array
    {
        return [
            'until' => 'datetime',
            'automatic' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id')->withTrashed();
    }

    /** Admin-facing label, e.g. "Suspended", "Selling restricted". */
    public function label(): string
    {
        return match ($this->action) {
            'warning' => 'Warning',
            'suspend' => 'Suspended',
            'ban' => 'Banned',
            'remove' => 'Removed',
            'reinstate' => 'Reinstated',
            'restore' => 'Restored',
            'restrict_selling' => 'Selling restricted',
            'lift_selling_restriction' => 'Selling restored',
            default => ucfirst($this->action),
        };
    }

    /** Badge colour family for label() — the token colours used across the admin. */
    public function tone(): string
    {
        return match ($this->action) {
            'ban', 'remove' => 'danger',
            'suspend', 'restrict_selling' => 'warning',
            'reinstate', 'restore', 'lift_selling_restriction' => 'success',
            default => 'info',
        };
    }
}
