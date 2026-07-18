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

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'barangay_id', 'avatar',
        'phone_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isBuyer(): bool { return $this->role === 'buyer'; }
    public function isSeller(): bool { return $this->role === 'seller'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function seller(): HasOne
    {
        return $this->hasOne(Seller::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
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
