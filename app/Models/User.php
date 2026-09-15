<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /** Rider self-reported availability — only meaningful when is_rider is true. */
    public const RIDER_STATUSES = ['available', 'busy', 'offline'];

    /** Vehicle types offered on the rider application form. */
    public const VEHICLE_TYPES = ['motorcycle', 'tricycle', 'other'];

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'avatar',
        'phone_verified_at',
        // User-supplied at registration; the review fields below
        // (id_verification_status, id_verified_at, id_verified_by,
        // id_rejection_reason) are admin-only and deliberately excluded.
        // is_rider is the same story — admin-only, toggled via forceFill()
        // in AdminBuyers, never user-settable — see the "Rider signup" note
        // in CLAUDE.md. municipality/rider_status are fine to leave
        // fillable: neither grants any capability by itself (unlike
        // is_rider), they're just informational — self-editable location
        // and self-toggled availability.
        'id_type', 'id_number', 'id_document_path',
        'municipality', 'rider_status',
        'purok', 'street', 'barangay', 'landmark',
        // Applicant-submitted rider documents — same reasoning as the
        // id_document_path fields above. The review OUTCOME columns
        // (rider_application_status, rider_application_rejection_reason,
        // rider_application_reviewed_by/at) are admin-only and deliberately
        // excluded, same as id_verification_status — see AdminRiders.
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
            'rider_application_reviewed_at' => 'datetime',
        ];
    }

    public function isBuyer(): bool { return $this->role === 'buyer'; }
    public function isSeller(): bool { return $this->role === 'seller'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isIdVerified(): bool { return $this->id_verification_status === 'verified'; }
    public function isRider(): bool { return (bool) $this->is_rider; }

    /** Has a pending or rejected self-service rider application on file — distinct from is_rider, which only flips true once approved. */
    public function hasRiderApplicationPending(): bool { return $this->rider_application_status === 'pending_review'; }
    public function hasRiderApplicationRejected(): bool { return $this->rider_application_status === 'rejected'; }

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

    public function riderApplicationReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_application_reviewed_by');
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

    public function unreadMessageCount(): int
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
