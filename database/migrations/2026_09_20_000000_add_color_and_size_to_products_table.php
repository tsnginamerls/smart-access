<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional descriptive attributes for products where they're relevant
 * (handicrafts, textiles, decor) — not used for pricing/stock like
 * product_variants, just plain info shown on the product page. Sellers
 * leave these blank for products where they don't apply (e.g. food).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('color')->nullable()->after('min_order');
            $table->string('size')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['color', 'size']);
        });
    }
};
