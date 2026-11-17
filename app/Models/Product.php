<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use SoftDeletes;

    protected $appends = ['thumbnail_url'];

    protected static function booted(): void
    {
        // A deleted product can't be bought: take it out of every cart.
        static::deleted(fn (Product $product) => CartItem::where('product_id', $product->id)->delete());
    }

    protected $fillable = [
        'seller_id', 'category_id',
        'name_en', 'name_fil', 'name_bisaya',
        'description_en', 'description_fil', 'description_bisaya',
        'story', 'price', 'stock', 'min_order', 'max_order',
        'color', 'size',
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
            'listing_reviewed_at' => 'datetime',
            'feedback_hidden_at' => 'datetime',
            'feedback_flagged_at' => 'datetime',
            'feedback_cleared_at' => 'datetime',
            'feedback_probation_until' => 'datetime',
            'feedback_admin_only' => 'boolean',
        ];
    }

    /** listing_status values — new listings wait for an admin while listing review is on (ListingReview). */
    public const LISTING_STATUSES = ['approved', 'pending', 'rejected'];

    /**
     * What buyers may see and buy: an active, admin-approved listing not
     * hidden by a bad review (ProductFeedback), whose seller is LGU-verified
     * (an admin revoking or rejecting the seller takes the products down) and
     * may sell — selling not restricted (SellerReputation / admin),
     * account not suspended, banned or removed (AccountModeration). A
     * suspension whose end date has passed already counts as active. Every
     * storefront query (catalog, product page, recommendations, harvest
     * calendar, map, API) goes through this one rule.
     */
    public function scopeListed($query)
    {
        return $query->where('products.active', true)
            ->where('products.listing_status', 'approved')
            ->whereNull('products.feedback_hidden_at')
            ->whereHas('seller', fn ($s) => $s->where('sellers.lgu_verified', true)->sellingAllowed());
    }

    /** Same rule as scopeListed() for a product already loaded. */
    public function isListed(): bool
    {
        return $this->active && $this->listing_status === 'approved' && ! $this->isHiddenByFeedback()
            && (bool) $this->seller?->lgu_verified && (bool) $this->seller?->canSell();
    }

    /** Hidden because of a bad review until good feedback outweighs it (ProductFeedback). */
    public function isHiddenByFeedback(): bool
    {
        return $this->feedback_hidden_at !== null;
    }

    /**
     * The product page is open to buyers only while the listing is approved
     * and the seller is LGU-verified and may sell; the seller who owns it and admins can always
     * preview it (e.g. a listing still waiting for review).
     */
    public function isViewableBy(?User $user): bool
    {
        if ($this->listing_status === 'approved' && ! $this->isHiddenByFeedback() && $this->seller?->lgu_verified && $this->seller->canSell()) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || ($user->isSeller() && $user->seller?->id === $this->seller_id));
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

    /**
     * The product's main name: its local (Bisaya) name, whatever language the
     * site is in — SariLikha is for the people of Carcanmadcarlan, and that
     * is the name they know it by. English when no Bisaya name was given.
     */
    public function getLocalizedNameAttribute(): string
    {
        return filled($this->name_bisaya) ? (string) $this->name_bisaya : (string) $this->name_en;
    }

    /** The English name as a small second line, when it differs from the main name. */
    public function getAlternateNameAttribute(): ?string
    {
        return filled($this->name_en) && $this->name_en !== $this->localized_name ? $this->name_en : null;
    }

    /**
     * The real, servable URL for this product's thumbnail — via
     * storage_url(), which resolves through config('filesystems.public_disk')
     * (R2 in production). Appended to JSON so client-side Alpine.js templates
     * (home.blade.php's Recently Viewed rail, product-detail.blade.php's
     * recommendations, sellers/profile.blade.php's product list) have a
     * ready-to-use URL instead of guessing at a path — a hardcoded
     * '/storage/' + thumbnail prefix only ever worked against the local disk
     * and silently 404s once files live on R2.
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        return storage_url($this->thumbnail);
    }

    /**
     * Storefront search: product names (all three languages), the English
     * description, and the seller's stall name, case-insensitive on every
     * database (PostgreSQL's LIKE is case-sensitive). Shared by the catalog
     * grid (ProductGrid) and the JSON API so both find the same products.
     */
    public function scopeSearch($query, ?string $term)
    {
        // Each word must appear somewhere (name in any language, description,
        // stall name or category), so "bamboo tray" finds bamboo trays and
        // word order doesn't matter. At most 6 words are used.
        $words = array_slice(preg_split('/\s+/u', mb_strtolower(trim((string) $term)), -1, PREG_SPLIT_NO_EMPTY), 0, 6);

        foreach ($words as $word) {
            $like = "%{$word}%";

            $query->where(function ($q) use ($like) {
                foreach (['name_en', 'name_fil', 'name_bisaya', 'description_en', 'description_fil', 'description_bisaya'] as $column) {
                    $q->orWhereRaw("LOWER({$column}) LIKE ?", [$like]);
                }
                $q->orWhereHas('seller', fn ($s) => $s->whereRaw('LOWER(business_name) LIKE ?', [$like]))
                  ->orWhereHas('category', fn ($c) => $c->whereRaw('LOWER(name_en) LIKE ?', [$like])->orWhereRaw('LOWER(name_bisaya) LIKE ?', [$like]));
            });
        }

        return $query;
    }

    /** Products whose seller is in one of Seller::MUNICIPALITIES; anything else = no filter. */
    public function scopeInMunicipality($query, ?string $municipality)
    {
        return in_array($municipality, Seller::MUNICIPALITIES, true)
            ? $query->whereHas('seller', fn ($s) => $s->where('municipality', $municipality))
            : $query;
    }

    public function isInStock(): bool
    {
        return $this->stock > 0 && $this->isListed();
    }

    public function isCurrentlySeasonal(): bool
    {
        if (! $this->seasonal) {
            return true;
        }
        $today = now()->startOfDay();
        return (! $this->season_start || $today->gte($this->season_start))
            && (! $this->season_end || $today->lte($this->season_end));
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
            ->listed()
            ->whereIn('id', $productIds)
            ->get()
            ->sortBy(fn ($p) => $productIds->search($p->id))
            ->values();
    }

    /**
     * Data-driven "Trending" products (panel feedback item 9's more literal
     * reading — surface real activity instead of only the admin-toggled
     * `featured` flag, which this is additive to, not a replacement for).
     *
     * Ranked by a weighted score over a rolling window: an order is worth
     * more than a view (5x) since it's a much stronger signal of interest.
     * The score computation (not the product hydration) is cached for a
     * short TTL — it touches product_views and order_items, two tables
     * that both grow continuously, so it shouldn't run on every homepage
     * load.
     *
     * This is a plain static method rather than a query scope (like
     * Product::recentlyViewedFor()) because the score comes from
     * aggregating two unrelated tables, which isn't expressible as clauses
     * added to a single Eloquent query.
     */
    public static function trending(int $days = 7, int $limit = 6): \Illuminate\Support\Collection
    {
        $cacheKey = "trending_products:{$days}d:{$limit}";

        $productIds = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($days, $limit) {
            $since = now()->subDays($days);

            $viewCounts = ProductView::query()
                ->where('viewed_at', '>=', $since)
                ->selectRaw('product_id, COUNT(*) as c')
                ->groupBy('product_id')
                ->pluck('c', 'product_id');

            $orderCounts = OrderItem::query()
                ->where('created_at', '>=', $since)
                ->selectRaw('product_id, COUNT(*) as c')
                ->groupBy('product_id')
                ->pluck('c', 'product_id');

            $scores = [];
            foreach ($viewCounts as $productId => $count) {
                $scores[$productId] = ($scores[$productId] ?? 0) + $count;
            }
            foreach ($orderCounts as $productId => $count) {
                $scores[$productId] = ($scores[$productId] ?? 0) + ($count * 5);
            }

            arsort($scores);

            return array_slice(array_keys($scores), 0, $limit);
        });

        if (empty($productIds)) {
            return collect();
        }

        $productIds = collect($productIds);

        return static::with(['seller.user', 'images'])
            ->listed()
            ->whereIn('id', $productIds)
            ->get()
            ->sortBy(fn ($p) => $productIds->search($p->id))
            ->values();
    }
}
