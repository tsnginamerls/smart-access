<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Clearer local (Bisaya / Cantilangnon) category names. Most importantly
 * "Giatay" (Preserved Foods) is a curse word, not a food term. Only rows
 * that still carry the original seeded name are touched, so a name an admin
 * already changed is kept.
 */
return new class extends Migration
{
    /** slug => [old seeded name, new name] */
    private const NAMES = [
        'preserved'   => ['Giatay', 'Gipreserba nga Pagkaon'],
        'handicrafts' => ['Gawi-gawi', 'Hinimo sa Kamot'],
        'produce'     => ['Presko nga Prutas', 'Presko nga Abot'],
        'woven'       => ['Hinabi', 'Linala'],
        'bamboo'      => ['Kawayan', 'Hinimo sa Kawayan'],
        'delicacies'  => ['Kalan-on', 'Kalan-on ug Pasalubong'],
    ];

    public function up(): void
    {
        foreach (self::NAMES as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('name_bisaya', $old)->update(['name_bisaya' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::NAMES as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('name_bisaya', $new)->update(['name_bisaya' => $old]);
        }
    }
};
