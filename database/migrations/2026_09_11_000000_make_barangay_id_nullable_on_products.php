<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Barangay feature (map/directory) was removed from the app. The
 * `barangay_id` columns are intentionally kept as vestigial nullable
 * columns rather than dropped, so historical rows keep their data.
 *
 * `products.barangay_id` was originally NOT NULL; make it nullable so
 * products can be created without a barangay going forward.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('barangay_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('barangay_id')->nullable(false)->change();
        });
    }
};
