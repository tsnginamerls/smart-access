<?php

namespace App\Support;

class DeliveryFeeCalculator
{
    /**
     * Flat-rate delivery fee estimate — the same Local/Cross-town split
     * already shown on the rider dashboard (comparing the seller's
     * municipality to the buyer's chosen delivery municipality), not a real
     * distance/routing calculation. An unset seller municipality can't be
     * confirmed "local", so it's treated as cross-town — the conservative
     * default, never the cheaper one.
     */
    public static function estimate(?string $sellerMunicipality, ?string $buyerMunicipality): float
    {
        $isLocal = $sellerMunicipality && $buyerMunicipality && $sellerMunicipality === $buyerMunicipality;

        return (float) config($isLocal ? 'services.delivery_fee_local' : 'services.delivery_fee_cross_town');
    }
}
