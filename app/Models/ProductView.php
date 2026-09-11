<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductView extends Model
{
    /**
     * Append-only view log — no updated_at column, so timestamps are managed
     * manually via viewed_at instead of Eloquent's created_at/updated_at pair.
     */
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'product_id', 'session_id', 'viewed_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Record a view for the given identity, skipping the insert if the same
     * identity viewed this exact product within the last 10 minutes — avoids
     * inflating the log (and later, trending counts) from page refreshes or
     * a buyer re-reading the same product page.
     */
    public static function record(int $productId, ?int $userId, ?string $sessionId): void
    {
        $recentDuplicate = static::query()
            ->where('product_id', $productId)
            ->when($userId, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->where('session_id', $sessionId))
            ->where('viewed_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($recentDuplicate) {
            return;
        }

        static::create([
            'user_id'    => $userId,
            'product_id' => $productId,
            'session_id' => $userId ? null : $sessionId,
            'viewed_at'  => now(),
        ]);
    }
}
