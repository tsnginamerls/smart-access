<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cart rows whose product was deleted (soft-deleted products stay in the
 * products table, so the foreign key never removed them). The cart badge in
 * every page's header read their price and failed, so the buyer got a 500 on
 * every page. Deleting a product now clears it from carts (Product::booted);
 * this removes the rows left from before.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('cart_items')
            ->whereIn('product_id', DB::table('products')->whereNotNull('deleted_at')->select('id'))
            ->delete();
    }

    public function down(): void
    {
        // Nothing to restore: the products are gone.
    }
};
