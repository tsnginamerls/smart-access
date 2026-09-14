<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extends the existing delivery-simulation columns (fulfillment_method,
     * delivery_status, rider_id, delivery_address) with proof-of-delivery,
     * COD-collection confirmation, and a failed-delivery outcome. Purely
     * additive — every column is nullable or defaulted, so the existing
     * pickup+OTP flow and the assigned/picked_up/out_for_delivery/delivered
     * stages are completely unaffected.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_proof_path')->nullable()->after('delivery_address');
            $table->boolean('cod_collected')->default(false)->after('delivery_proof_path');
            $table->string('delivery_failed_reason')->nullable()->after('cod_collected');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_proof_path', 'cod_collected', 'delivery_failed_reason']);
        });
    }
};
