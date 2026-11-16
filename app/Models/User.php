<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /** Accepted government-ID types for registration verification. */
    public const ID_TYPES = [
        'national_id'    => 'Philippine National ID (PhilSys)',
        'drivers_license' => "Driver's License",
        'passport'        => 'Passport',
        'umid'            => 'UMID',
        'voters_id'       => "Voter's ID / Certificate",
        'philhealth_id'   => 'PhilHealth ID',
        'postal_id'       => 'Postal ID',
        'sss_id'          => 'SSS ID',
        'other'           => 'Other valid government ID',
    ];

    /**
     * Language for messages sent *to* this user (emails, SMS): their saved
     * choice, else Bisaya — the same rule as UserNotifier.
     */
    public function notificationLocale(): string
    {
        return in_array($this->locale, ['en', 'bsy'], true) ? $this->locale : 'bsy';
    }

    /**
     * The account for a phone number, whichever way it was typed or stored
     * at registration (09…, +639…, 639…, with or without spaces/dashes).
     * Used by OTP sign-in and forgot-password.
     */
    public static function findByPhone(string $phone): ?self
    {
        $digits = preg_replace('/\D/', '', $phone);
        if ($digits === '') {
            return null;
        }

        $local = preg_replace('/^63/', '0', $digits);           // 0917…
        $variants = array_unique([trim($phone), $digits, $local, '+63' . substr($local, 1), '63' . substr($local, 1)]);

        return static::whereIn('phone', $variants)->first();
    }

    /** Rider self-reported availability — only meaningful when is_rider is true. */
    public const RIDER_STATUSES = ['available', 'busy', 'offline'];

    /** Vehicle types a rider account may be tagged with (admin-set, informational only). */
    public const VEHICLE_TYPES = ['motorcycle', 'tricycle', 'other'];

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'avatar',
        'phone_verified_at',
        // User-supplied at registration; the review fields below
        // (id_verification_status, id_verified_at, id_verified_by,
        // id_rejection_reason) are admin-only and deliberately excluded.
        // is_rider is the same story — admin-only, toggled via forceFill()
        // in AdminBuyers/AdminRiders, never user-settable. municipality/
        // rider_status are fine to leave fillable: neither grants any
        // capability by itself (unlike is_rider), they're just informational
        // — self-editable location and self-toggled availability.
        'id_type', 'id_number', 'id_document_path', 'id_document_back_path', 'selfie_path',
        'municipality', 'rider_status',
        'purok', 'street', 'barangay', 'landmark',
        'vehicle_type', 'drivers_license_path', 'vehicle_or_cr_path',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'id_verified_at' => 'datetime',
            'is_rider' => 'boolean',
            'rider_guidelines_accepted_at' => 'datetime',
            'location_updated_at' => 'datetime',
            'suspended_until' => 'datetime',
            'account_status_changed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'face_checked_at' => 'datetime',
            'face_match_score' => 'decimal:2',
            'liveness_checked_at' => 'datetime',
            'selfie_liveness_frames' => 'array',
            'selfie_liveness_meta' => 'array',
            'id_ocr_checked_at' => 'datetime',
        ];
    }

    public function isBuyer(): bool { return $this->role === 'buyer'; }
    public function isSeller(): bool { return $this->role === 'seller'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isIdVerified(): bool { return $this->id_verification_status === 'verified'; }
    public function isRider(): bool { return (bool) $this->is_rider; }

    /**
     * Suspended right now — a suspension with an end date stops counting the
     * moment it passes (AccountModeration::expireIfDue() then tidies the row).
     */
    public function isSuspended(): bool
    {
        return $this->account_status === 'suspended'
            && ($this->suspended_until === null || $this->suspended_until->isFuture());
    }

    public function isBanned(): bool { return $this->account_status === 'banned'; }

    /** Can't sign in or use the site (suspended or banned). */
    public function isBlocked(): bool { return $this->isBanned() || $this->isSuspended(); }

    /**
     * Why this account can't sign in, in the visitor's language.
     *
     * $withReason adds the admin's stated reason. Pass it only once the person
     * has proved who they are (correct password, verified code, open session):
     * the OTP "send code" step answers anyone who types a phone number.
     */
    public function blockedMessage(bool $withReason = false): string
    {
        if ($this->isBanned()) {
            $message = __('account.banned_message');
        } else {
            $message = $this->suspended_until
                ? __('account.suspended_until_message', ['date' => $this->suspended_until->timezone(config('app.timezone'))->format('M j, Y g:i A')])
                : __('account.suspended_message');
        }

        return $withReason && filled($this->account_status_reason)
            ? $message . ' ' . __('account.blocked_reason', ['reason' => $this->account_status_reason])
            : $message;
    }

    /** Possible-duplicate flags raised for this account (DuplicateAccountDetector). */
    public function duplicateFlags(): HasMany
    {
        return $this->hasMany(AccountDuplicateFlag::class);
    }

    /** Moderation history, newest first. */
    public function sanctions(): HasMany
    {
        return $this->hasMany(AccountSanction::class)->latest();
    }

    /**
     * Why an admin should look twice before approving this account: a face
     * check that didn't match, or possible duplicate accounts. Null when the
     * identity checks found nothing (AdminIdentityCheck).
     */
    public function identityWarning(): ?string
    {
        $reasons = [];
        if ($this->face_match_status === 'mismatch') {
            $reasons[] = 'the selfie does not match the ID photo';
        } elseif ($this->face_match_status === 'no_face') {
            $reasons[] = 'no face was found in the ID or selfie';
        } elseif ($this->face_match_status === 'match' && $this->face_match_score !== null && (float) $this->face_match_score < self::FACE_LOW_CONFIDENCE) {
            $reasons[] = 'the face match is low-confidence (' . round((float) $this->face_match_score) . '%)';
        }
        if ($this->id_ocr_status === 'mismatch') {
            $reasons[] = 'the typed ID number does not match the number on the ID photo';
        } elseif ($this->id_ocr_status === 'unreadable') {
            $reasons[] = 'the ID number could not be read from the ID photo';
        }
        if ($this->id_name_status === 'mismatch') {
            $reasons[] = 'the name does not match the name on the ID';
        }
        if ($this->liveness_status === 'not_done') {
            $reasons[] = 'no live face scan (the selfie was uploaded)';
        }
        $flags = AccountDuplicateFlag::open()->where('user_id', $this->id)->count();
        if ($flags) {
            $reasons[] = "{$flags} possible duplicate account(s)";
        }

        return $reasons ? 'Identity check: ' . implode(' and ', $reasons) . '. Approve anyway?' : null;
    }

    /** Where an admin reviews this account (Sellers / Riders / Buyers page, searched by name). */
    public function adminReviewUrl(): string
    {
        $route = match (true) {
            $this->isSeller() => 'admin.sellers',
            (bool) $this->is_rider => 'admin.riders',
            default => 'admin.buyers',
        };

        return route($route, ['search' => $this->name]);
    }

    /**
     * A face "match" scoring below this (%) is low-confidence: the admin is
     * warned and has to state a reason to approve (identityWarning()).
     */
    public const FACE_LOW_CONFIDENCE = 65;

    /** Accepted the current Seller Terms and Conditions (SellerTerms::version()). */
    public function hasAcceptedCurrentTerms(): bool
    {
        return $this->terms_accepted_at !== null && $this->terms_version === \App\Services\SellerTerms::version();
    }

    /** Rider has accepted the rider guidelines (required before going online). */
    public function hasAcceptedRiderGuidelines(): bool { return $this->rider_guidelines_accepted_at !== null; }

    /**
     * Only buyer accounts shop (add to cart, Buy Now, checkout). Admins and
     * sellers who want to buy use a separate buyer account, the same way a
     * rider does — one account per role.
     */
    public function canShop(): bool { return $this->isBuyer() && ! $this->isRider(); }

    /** Why this account can't shop, for the toast / notice shown instead. */
    public function cannotShopMessage(): string
    {
        return $this->isRider() ? __('delivery.rider_cannot_order') : __('buyer.buyer_account_required');
    }

    /**
     * What to call this account in the UI. A rider is stored as role=buyer
     * (is_rider is a flag, not a role) but is a delivery-only account, so it
     * should never be labelled "buyer" anywhere a person can see it.
     */
    public function roleLabel(): string
    {
        return $this->isRider() ? 'rider' : (string) $this->role;
    }

    /** Formatted purok/street/barangay/municipality/province, or null if nothing's been set yet. */
    public function fullAddress(): ?string
    {
        return \App\Support\AddressFormatter::compose(
            $this->purok, $this->street, $this->barangay, $this->municipality, $this->landmark
        );
    }

    public function seller(): HasOne
    {
        return $this->hasOne(Seller::class);
    }

    public function idVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_verified_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /** Orders this user is the assigned rider for — only meaningful when isRider(). */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'rider_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function preOrders(): HasMany
    {
        return $this->hasMany(PreOrder::class, 'buyer_id');
    }

    public function harvestAlerts(): HasMany
    {
        return $this->hasMany(HarvestAlert::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'buyer_id');
    }

    /** Sellers this user (a buyer) follows. */
    public function followedSellers(): BelongsToMany
    {
        return $this->belongsToMany(Seller::class, 'seller_follows', 'buyer_id', 'seller_id')->withTimestamps();
    }

    public function isFollowing(Seller $seller): bool
    {
        return $this->followedSellers()->where('sellers.id', $seller->id)->exists();
    }

    /** Asked for by several parts of every page (top bar, bottom nav, badges) — counted once. */
    private ?int $unreadMessageCountMemo = null;

    public function unreadMessageCount(): int
    {
        return $this->unreadMessageCountMemo ??= $this->countUnreadMessages();
    }

    private function countUnreadMessages(): int
    {
        if ($this->isBuyer()) {
            return \App\Models\Message::whereHas('conversation', fn ($q) => $q->where('buyer_id', $this->id))
                ->where('sender_id', '!=', $this->id)
                ->whereNull('read_at')
                ->count();
        }

        if ($this->isSeller() && $this->seller) {
            return \App\Models\Message::whereHas('conversation', fn ($q) => $q->where('seller_id', $this->seller->id))
                ->where('sender_id', '!=', $this->id)
                ->whereNull('read_at')
                ->count();
        }

        return 0;
    }
}
