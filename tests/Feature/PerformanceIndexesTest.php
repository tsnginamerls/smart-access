<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The hot lookup columns are indexed (PostgreSQL doesn't index foreign keys on its own). */
class PerformanceIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_busy_lookups_have_indexes(): void
    {
        foreach ([
            'products' => ['seller_id'], 'order_items' => ['order_id'], 'orders' => ['buyer_id', 'created_at'],
            'reviews' => ['product_id', 'approved'], 'cart_items' => ['user_id'],
        ] as $table => $columns) {
            $this->assertTrue(Schema::hasIndex($table, $columns), $table . ' (' . implode(', ', $columns) . ')');
        }
    }
}
