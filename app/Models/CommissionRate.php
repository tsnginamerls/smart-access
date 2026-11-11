<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One dated commission rate — the default, a category rate or a seller rate
 * (App\Services\Commission). A category/seller row with a NULL rate removes
 * that override from its effective date on. Rows are never edited: a change
 * is a new row, so the table is the change history.
 */
class CommissionRate extends Model
{
    public const SCOPES = ['default' => 'Default (all sellers)', 'category' => 'Category', 'seller' => 'Seller'];

    protected $fillable = ['scope', 'category_id', 'seller_id', 'rate', 'effective_from', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** "Default", "Category: Kakanin", "Seller: Lola Ising's". */
    public function targetLabel(): string
    {
        return match ($this->scope) {
            'category' => 'Category: ' . ($this->category?->name_en ?? '#' . $this->category_id),
            'seller' => 'Seller: ' . ($this->seller?->business_name ?? '#' . $this->seller_id),
            default => 'Default (all sellers)',
        };
    }
}
