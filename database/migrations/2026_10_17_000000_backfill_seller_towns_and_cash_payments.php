<?php

use App\Support\Locations;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data repair, safe to run on the live database:
 *
 * 1. Sellers that only have the old free-text `address` (e.g. the seeded
 *    "Barangay Poblacion, Carrascal, Surigao del Sur") get their
 *    `municipality` filled in when the address names exactly one service
 *    town — without it every delivery from them was charged the cross-town
 *    fee and they were missing from the town filters / Featured by Town.
 *    The barangay is set only when it is an official barangay of that town;
 *    any other leftover text goes into `street` (when empty) so the
 *    displayed address reads exactly as before.
 * 2. Completed cash orders were never marked paid (cash changes hands at
 *    pickup / on delivery), so they showed "not yet paid" forever. Pickup
 *    ones, and delivery ones whose rider confirmed the cash, become paid.
 *
 * Only empty fields / 'unpaid' rows are touched.
 */
return new class extends Migration
{
    private const TOWNS = ['Carrascal', 'Cantilan', 'Madrid', 'Carmen', 'Lanuza'];

    public function up(): void
    {
        DB::table('sellers')
            ->where(fn ($q) => $q->whereNull('municipality')->orWhere('municipality', ''))
            ->whereNotNull('address')
            ->orderBy('id')
            ->each(function ($seller) {
                $towns = array_values(array_filter(self::TOWNS, fn ($t) => preg_match('/\b' . preg_quote($t, '/') . '\b/i', $seller->address)));
                if (count($towns) !== 1) {
                    return; // no town, or ambiguous — leave it for the seller to set
                }
                $town = $towns[0];

                $leftovers = array_values(array_filter(
                    array_map('trim', explode(',', $seller->address)),
                    fn ($part) => $part !== '' && strcasecmp($part, $town) !== 0 && strcasecmp($part, 'Surigao del Sur') !== 0,
                ));

                $update = ['municipality' => $town];

                if (blank($seller->barangay) && $leftovers) {
                    $candidate = preg_replace('/^(barangay|brgy\.?)\s+/i', '', $leftovers[0]);
                    foreach (Locations::barangays($town) as $official) {
                        $plain = trim(preg_replace('/\s*\(Pob\.\)$/', '', $official));
                        if (strcasecmp($candidate, $official) === 0 || strcasecmp($candidate, $plain) === 0) {
                            $update['barangay'] = $official;
                            array_shift($leftovers);
                            break;
                        }
                    }
                }

                if ($leftovers && blank($seller->street) && blank($seller->purok)) {
                    $update['street'] = implode(', ', $leftovers);
                }

                DB::table('sellers')->where('id', $seller->id)->update($update);
            });

        DB::table('orders')
            ->where('status', 'completed')
            ->where('payment_method', 'cod')
            ->where('payment_status', 'unpaid')
            ->where(fn ($q) => $q->where('fulfillment_method', '!=', 'delivery')->orWhereNull('fulfillment_method')->orWhere('cod_collected', true))
            ->update(['payment_status' => 'paid']);
    }

    public function down(): void
    {
        // Data repair only — nothing to undo safely.
    }
};
