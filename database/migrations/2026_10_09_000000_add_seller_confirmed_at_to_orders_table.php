<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the seller confirmed every item of the order — the starting point of
 * the buyer's "estimated arrival" (App\Support\OrderEta). Separate from
 * confirmed_at, which PaymentController sets when a GCash payment clears
 * (before the seller has looked at the order at all). Nullable: orders
 * confirmed before this column existed simply show no estimate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('seller_confirmed_at')->nullable()->after('confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('seller_confirmed_at');
        });
    }
};
