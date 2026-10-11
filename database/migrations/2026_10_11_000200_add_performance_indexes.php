<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns every busy page filters, joins or sorts on.
 * PostgreSQL (production) does NOT index foreign-key columns automatically
 * (MySQL does), so lookups such as "this buyer's orders", "this seller's
 * items" or "this product's reviews" scanned whole tables as data grew.
 * Each index is created only if the table/columns exist and no index on
 * exactly those columns is there yet, so it's safe on every database.
 */
return new class extends Migration
{
    /** table => list of column sets */
    private const INDEXES = [
        'products'           => [['seller_id'], ['category_id'], ['active', 'created_at']],
        'product_images'     => [['product_id']],
        'product_variants'   => [['product_id']],
        'order_items'        => [['order_id'], ['product_id'], ['seller_id', 'seller_status']],
        'orders'             => [['buyer_id', 'created_at'], ['rider_id'], ['group_order_id'], ['fulfillment_method', 'status']],
        'cart_items'         => [['user_id'], ['product_id']],
        'reviews'            => [['product_id', 'approved'], ['order_id']],
        'sellers'            => [['user_id'], ['municipality']],
        'authenticity_seals' => [['product_id']],
        'harvest_alerts'     => [['product_id']],
        'messages'           => [['conversation_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $sets) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($sets as $columns) {
                if (! Schema::hasColumns($table, $columns) || Schema::hasIndex($table, $columns)) {
                    continue;
                }
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $this->name($table, $columns)));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $sets) {
            foreach ($sets as $columns) {
                $name = $this->name($table, $columns);
                if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }

    private function name(string $table, array $columns): string
    {
        return 'perf_' . $table . '_' . implode('_', $columns) . '_idx';
    }
};
