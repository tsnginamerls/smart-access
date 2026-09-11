<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'seller_id', 'category_id',
        'name_en', 'name_fil', 'name_bisaya',
        'description_en', 'description_fil', 'description_bisaya',
        'story', 'price', 'stock', 'min_order', 'max_order',
        'seasonal', 'season_start', 'season_end',
        'active', 'featured', 'thumbnail',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'seasonal' => 'boolean',
            'active' => 'boolean',
            'featured' => 'boolean',
            'season_start' => 'date',
            'season_end' => 'date',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function authenticitySeal(): HasOne
    {
        return $this->hasOne(AuthenticitySeal::class);
    }

    public function harvestCalendar(): HasMany
    {
        return $this->hasMany(HarvestCalendar::class);
    }

    public function harvestAlerts(): HasMany
    {
        return $this->hasMany(HarvestAlert::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->where('active', true)->orderBy('sort_order');
    }

    public function allVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function preOrders(): HasMany
    {
        return $this->hasMany(PreOrder::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('approved', true)->latest();
    }

    public function averageRating(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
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

    public function isInStock(): bool
    {
        return $this->stock > 0 && $this->active;
    }

    public function isCurrentlySeasonal(): bool
    {
        if (! $this->seasonal) {
            return true;
        }
        $today = now()->toDateString();
        return $today >= $this->season_start && $today <= $this->season_end;
    }

    /**
     * Most-recently-viewed products for a buyer (by user_id) or a guest (by
     * session_id), deduplicated and most-recent-first. Panel feedback item 7
     * ("recommend what they visit most") — see ProductView::record().
     */
    public static function recentlyViewedFor(?int $userId, ?string $sessionId, int $limit = 8): \Illuminate\Support\Collection
    {
        if (! $userId && ! $sessionId) {
            return collect();
        }

        $productIds = ProductView::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->where('session_id', $sessionId))
            ->orderByDesc('viewed_at')
            ->pluck('product_id')
            ->unique()
            ->take($limit)
            ->values();

        if ($productIds->isEmpty()) {
            return collect();
        }

        return static::with(['seller.user', 'images'])
            ->where('active', true)
            ->whereIn('id', $productIds)
            ->get()
            ->sortBy(fn ($p) => $productIds->search($p->id))
            ->values();
    }
}
