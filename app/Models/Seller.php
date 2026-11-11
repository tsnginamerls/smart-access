<?php

namespace App\Models;

use App\Models\Review;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
{
    /**
     * The five municipalities SariLikha actually serves (CarCanMadCarLan
     * — Carrascal, Cantilan, Madrid, Carmen, Lanuza). Single source of
     * truth for the seller profile form and the admin Riders municipality
     * picker, so the two lists can never drift apart.
     */
    public const MUNICIPALITIES = ['Carrascal', 'Cantilan', 'Madrid', 'Carmen', 'Lanuza'];

    protected $fillable = [
        'user_id', 'business_name', 'bio', 'profile_photo', 'profile_video',
        'lgu_verified', 'verified_by', 'verified_at', 'capacity_status',
        'gcash_number', 'bank_name', 'bank_account_number', 'bank_account_name',
        'latitude', 'longitude', 'address', 'municipality',
        'purok', 'street', 'barangay', 'landmark',
        'dti_cert_path', 'sanitary_permit_path', 'barangay_clearance_path', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'lgu_verified' => 'boolean',
            'verified_at' => 'datetime',
            'dti_cert_expires_at' => 'date',
            'sanitary_permit_expires_at' => 'date',
            'barangay_clearance_expires_at' => 'date',
            'selling_restricted_at' => 'datetime',
            'commission_rate' => 'decimal:2',
        ];
    }

    /**
     * Sellers whose listings may be shown: selling not restricted and the
     * owner's account active (a suspension past its end date counts as
     * active; a removed — soft-deleted — account never matches).
     */
    public function scopeSellingAllowed($query)
    {
        return $query->whereNull('sellers.selling_restricted_at')
            ->whereHas('user', fn ($u) => $u->whereNull('users.deleted_at')->where(fn ($q) => $q
                ->where('account_status', 'active')
                ->orWhere(fn ($s) => $s->where('account_status', 'suspended')->whereNotNull('suspended_until')->where('suspended_until', '<', now()))));
    }

    public function isSellingRestricted(): bool
    {
        return $this->selling_restricted_at !== null;
    }

    /** Same rule as scopeSellingAllowed() for a seller already loaded. */
    public function canSell(): bool
    {
        return ! $this->isSellingRestricted() && $this->user !== null && ! $this->user->isBlocked() && ! $this->user->trashed();
    }

    protected static function booted(): void
    {
        // Keep the legacy free-text `address` column composed from the
        // structured fields whenever they change, so every existing view
        // that reads $seller->address directly (admin list, product page,
        // public profile, map popup) keeps working without modification —
        // same "composed string, no new consumers to update" choice made
        // for orders.delivery_address.
        static::saving(function (Seller $seller) {
            if ($seller->isDirty(['purok', 'street', 'barangay', 'municipality', 'landmark'])) {
                $composed = $seller->fullAddress();
                if ($composed !== null) {
                    $seller->address = $composed;
                }
            }
        });
    }

    /** Formatted purok/street/barangay/municipality/province, or null if nothing's been set yet. */
    public function fullAddress(): ?string
    {
        return \App\Support\AddressFormatter::compose(
            $this->purok, $this->street, $this->barangay, $this->municipality, $this->landmark
        );
    }

    /**
     * Where a buyer collects a pickup order: the seller's own stall/home
     * address (pickup happens at the seller's location, not a shared
     * pickup point). Null when the seller hasn't set one.
     */
    public function pickupAddress(): ?string
    {
        return $this->fullAddress() ?? (filled($this->address) ? $this->address : null);
    }

    /**
     * Google Maps link to the pickup location: exact pin when the seller
     * set coordinates, otherwise a search for the address. Opens the Maps
     * app on phones. Null when there's nothing to point at.
     */
    public function mapsUrl(): ?string
    {
        $query = $this->hasLocation()
            ? "{$this->latitude},{$this->longitude}"
            : $this->pickupAddress();

        return $query ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query) : null;
    }

    /**
     * withTrashed(): a removed seller's account (AccountModeration::remove)
     * still names the stall on past orders and reviews. Anything that should
     * only see live sellers uses scopeSellingAllowed() / canSell().
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Buyers following this seller. */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'seller_follows', 'seller_id', 'buyer_id')->withTimestamps();
    }

    public function followersCount(): int
    {
        return $this->followers()->count();
    }

    public function isAvailable(): bool
    {
        return $this->capacity_status !== 'unavailable';
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** The 4 documents an LGU admin checks during seller review. */
    public const VERIFICATION_DOCUMENT_TOTAL = 4;

    /** How many of the 4 verification documents this seller has actually submitted. */
    public function verificationDocumentsSubmittedCount(): int
    {
        return collect([
            $this->dti_cert_path,
            $this->sanitary_permit_path,
            $this->barangay_clearance_path,
            $this->user?->id_document_path,
        ])->filter()->count();
    }

    public function hasAllVerificationDocuments(): bool
    {
        return $this->verificationDocumentsSubmittedCount() === self::VERIFICATION_DOCUMENT_TOTAL;
    }

    public function growthScore(): int
    {
        return $this->growthBreakdown()['total'];
    }

    /**
     * Seller-facing growth score (0-100), shown with its parts on the
     * Analytics page so a seller can see exactly what to improve:
     *   - Completion (up to 40): completed orders out of all *finished*
     *     orders (completed + cancelled), counted per checkout. Orders still
     *     open don't count against the seller — a burst of new orders used to
     *     lower this score, because it compared against every line item.
     *   - Ratings (up to 30): average of approved reviews, out of 5.
     *   - Revenue (up to 30): 3 points per ₱1,000 of completed sales, capped
     *     at ₱10,000.
     *
     * @return array{total: int, completion: array{points: int, max: int, rate: ?int, completed: int, finished: int}, ratings: array{points: int, max: int, average: ?float, count: int}, revenue: array{points: int, max: int, amount: float, target: int}}
     */
    public function growthBreakdown(): array
    {
        $completed = $this->completedOrderCount();
        $cancelled = $this->orderItems()
            ->whereHas('order', fn ($q) => $q->where('status', 'cancelled'))
            ->distinct('order_id')
            ->count('order_id');
        $finished = $completed + $cancelled;
        $rate = $finished > 0 ? $completed / $finished : null;

        $reviews = Review::where('approved', true)->whereHas('product', fn ($q) => $q->where('seller_id', $this->id));
        $reviewCount = (clone $reviews)->count();
        $average = $reviewCount > 0 ? (float) $reviews->avg('rating') : null;

        $revenue = (float) $this->orderItems()->whereHas('order', fn ($q) => $q->where('status', 'completed'))->sum('subtotal');

        $completionPts = $rate !== null ? $rate * 40 : 0;
        $ratingPts     = $average !== null ? ($average / 5) * 30 : 0;
        $revenuePts    = min(30, ($revenue / 1000) * 3);

        return [
            'total'      => (int) round($completionPts + $ratingPts + $revenuePts),
            'completion' => ['points' => (int) round($completionPts), 'max' => 40, 'rate' => $rate !== null ? (int) round($rate * 100) : null, 'completed' => $completed, 'finished' => $finished],
            'ratings'    => ['points' => (int) round($ratingPts), 'max' => 30, 'average' => $average !== null ? round($average, 1) : null, 'count' => $reviewCount],
            'revenue'    => ['points' => (int) round($revenuePts), 'max' => 30, 'amount' => $revenue, 'target' => 10000],
        ];
    }

    /**
     * Number of distinct completed orders that include at least one of this
     * seller's products (not order_items — a seller with 3 items in one
     * order has completed 1 order, not 3).
     */
    public function completedOrderCount(): int
    {
        return $this->orderItems()
            ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
            ->distinct('order_id')
            ->count('order_id');
    }

    public function averageRating(): float
    {
        // Approved reviews only — the same ones buyers can see.
        return round(Review::where('approved', true)->whereHas('product', fn ($q) => $q->where('seller_id', $this->id))->avg('rating') ?? 0, 1);
    }

    /**
     * Buyer-facing trust score (panel feedback: trust/safety research cited
     * in the roadmap). Deliberately a simple, documented weighted sum
     * rather than a black-box formula — it's a thing a capstone panel can
     * ask about and get a straight answer to:
     *   - LGU-verified business:        30 pts
     *   - ID-verified account owner:    20 pts
     *   - Completed orders (capped):    up to 30 pts (2 pts each, caps at 15 orders)
     *   - Average product rating:       up to 20 pts (rating/5 * 20)
     * This is separate from growthScore(), which measures seller
     * performance/revenue for the seller's own dashboard — trustScore()
     * measures what a buyer should see before they order.
     */
    public function trustScore(): int
    {
        $lguPoints   = $this->lgu_verified ? 30 : 0;
        $idPoints    = $this->user->isIdVerified() ? 20 : 0;
        $orderPoints = min(30, $this->completedOrderCount() * 2);
        $ratingPoints = ($this->averageRating() / 5) * 20;

        return (int) round($lguPoints + $idPoints + $orderPoints + $ratingPoints);
    }

    /**
     * Which trust badges this seller has actually earned, for conditional
     * rendering — never show an unearned/empty-state badge.
     */
    public function trustBadges(): array
    {
        $orderCount = $this->completedOrderCount();

        return [
            'lgu_verified' => (bool) $this->lgu_verified,
            'id_verified'  => $this->user->isIdVerified(),
            'orders_completed' => $orderCount >= 5 ? $orderCount : null,
        ];
    }
}
