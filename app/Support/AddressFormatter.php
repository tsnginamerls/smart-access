<?php

namespace App\Support;

class AddressFormatter
{
    /**
     * Every service-area address in this app is one of: Purok/Sitio, Street
     * (optional), Barangay, Municipality, Province (always this one — see
     * PROVINCE below, never collected as input), Landmark (optional). Used
     * by User (buyer address), Seller (business address), and BuyerCart
     * (per-order delivery address) so the exact same format never drifts
     * apart across the three.
     */
    public const PROVINCE = 'Surigao del Sur';

    public static function compose(
        ?string $purok,
        ?string $street,
        ?string $barangay,
        ?string $municipality,
        ?string $landmark = null,
    ): ?string {
        // PROVINCE is a constant, always present — without this guard,
        // "nothing set" would still compose to a lone "Surigao del Sur"
        // instead of the null a truly-empty address should be.
        $hasAnyContent = collect([$purok, $street, $barangay, $municipality])->contains(fn ($v) => filled($v));
        if (! $hasAnyContent) {
            return null;
        }

        $line = collect([$purok, $street])
            ->filter(fn ($v) => filled($v))
            ->implode(', ');

        $locality = collect([
            $barangay ? "Brgy. {$barangay}" : null,
            $municipality,
            self::PROVINCE,
        ])->filter(fn ($v) => filled($v))->implode(', ');

        $full = collect([$line, $locality])->filter(fn ($v) => filled($v))->implode(', ');

        return $landmark ? "{$full} ({$landmark})" : $full;
    }
}
