<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * An "Others" category for products that fit none of the specific ones
 * (IT-expert feedback). Data-only and idempotent.
 *
 * Only touches a database that already has categories (i.e. the live one,
 * seeded before "Others" existed). A fresh database is left empty: fresh
 * installs get "Others" from CategorySeeder, and the backup restore
 * (DatabaseBackupService) loads a backup into freshly migrated, empty
 * tables — a row inserted here would collide with the backup's own ids.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('categories')->exists() || DB::table('categories')->where('slug', 'others')->exists()) {
            return;
        }

        DB::table('categories')->insert([
            'name_en'     => 'Others',
            'name_fil'    => 'Iba pa',
            'name_bisaya' => 'Uban pa',
            'slug'        => 'others',
            'type'        => 'other',
            'icon'        => '📦',
            'active'      => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    public function down(): void
    {
        $id = DB::table('categories')->where('slug', 'others')->value('id');

        // Never orphan a seller's products.
        if ($id && ! DB::table('products')->where('category_id', $id)->exists()) {
            DB::table('categories')->where('id', $id)->delete();
        }
    }
};
