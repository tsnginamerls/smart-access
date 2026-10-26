<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Commission a seller settled with the platform — recorded by an admin (App\Services\Commission). */
class CommissionSettlement extends Model
{
    public const METHODS = [
        'cash' => 'Cash',
        'gcash' => 'GCash',
        'bank' => 'Bank transfer',
        'payout_deduction' => 'Deducted from payout',
    ];

    protected $fillable = ['seller_id', 'amount', 'method', 'reference', 'notes', 'settled_on', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'settled_on' => 'date',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }
}
