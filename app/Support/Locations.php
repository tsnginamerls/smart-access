<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Province → Municipality → Barangay data (config/locations.php) and the
 * validation that keeps addresses inside it.
 */
class Locations
{
    /** @return array<string, list<string>> municipality => barangays */
    public static function all(): array
    {
        return config('locations.barangays', []);
    }

    /** @return list<string> */
    public static function barangays(?string $municipality): array
    {
        return self::all()[$municipality] ?? [];
    }

    public static function isBarangayOf(?string $barangay, ?string $municipality): bool
    {
        return in_array($barangay, self::barangays($municipality), true);
    }

    /** Validation rule: the barangay must belong to the chosen municipality. */
    public static function barangayRule(?string $municipality): \Illuminate\Validation\Rules\In
    {
        return Rule::in(self::barangays($municipality));
    }

    /** @return array{0: float, 1: float} where the map pin picker opens for a town */
    public static function center(?string $municipality): array
    {
        return config("locations.centers.{$municipality}") ?? config('locations.default_center');
    }

    /** Coordinates that plausibly belong to the service area (a sanity bound, not a geofence). */
    public static function coordinateRules(bool $required = false): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            'latitude'  => [$presence, 'numeric', 'between:8.5,10.5', 'required_with:longitude'],
            'longitude' => [$presence, 'numeric', 'between:125.5,126.6', 'required_with:latitude'],
        ];
    }
}
