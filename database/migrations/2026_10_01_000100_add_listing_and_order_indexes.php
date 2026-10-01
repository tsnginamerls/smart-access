<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Composite indexes for the busiest list queries. PostgreSQL (production)
 * does not index foreign-key columns automatically, so these filters were
 * scanning whole tables as data grows:
 *  - products(active, category_id): the catalog grid's category filter
 *  - products(seller_id, active): seller profile / seller products list
 *  - order_items(seller_id, seller_status): seller orders, notifications,
 *    and the pending-orders nav badge on every seller page load
 *  - orders(buyer_id, status): My Orders tabs and the profile shortcuts
 */
return new class extends Migration
{
    private array $indexes = [
        'products'    => [['active', 'category_id'], ['seller_id', 'active']],
        'order_items' => [['seller_id', 'seller_status']],
        'orders'      => [['buyer_id', 'status']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $sets) {
            foreach ($sets as $columns) {
                if (! Schema::hasIndex($table, $columns)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($columns));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $sets) {
            foreach ($sets as $columns) {
                if (Schema::hasIndex($table, $columns)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($columns));
                }
            }
        }
    }
};
