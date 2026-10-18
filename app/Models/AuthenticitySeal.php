<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthenticitySeal extends Model
{
    protected $table = 'authenticity_seals';

    protected $fillable = ['product_id', 'qr_code', 'verified_by', 'verified_at', 'notes'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verified_by !== null && $this->verified_at !== null;
    }

    /** A seal for a product that has none yet (same QR as SellerProductForm makes). */
    public static function issueFor(Product $product): self
    {
        $qrCode = \Illuminate\Support\Str::uuid()->toString();
        \Illuminate\Support\Facades\Storage::disk(config('filesystems.public_disk'))->put(
            "qrcodes/{$qrCode}.svg",
            \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(300)->generate(url("/verify/{$qrCode}"))
        );

        return self::create(['product_id' => $product->id, 'qr_code' => $qrCode]);
    }
}
