<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A seller's request to bring back a product hidden by a bad review
 * ("Request re-review"); the admin approves (restores) or rejects it.
 * App\Services\ProductFeedback::requestReReview() / decideAppeal().
 */
class ProductFeedbackAppeal extends Model
{
    protected $fillable = ['product_id', 'seller_id', 'note', 'status', 'admin_note', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
