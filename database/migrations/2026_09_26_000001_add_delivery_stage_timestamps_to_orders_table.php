<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-stage delivery timestamps, so the rider dashboard can show how long a
 * delivery actually took (assigned -> delivered) instead of just the current
 * stage. assigned_at is set once, on first assignment, and never overwritten
 * by a later retry (RiderDashboard::retryDelivery) — the average delivery
 * time is meant to reflect the whole lifetime of the order, not just its
 * most recent attempt. delivered_at is deliberately separate from the
 * existing completed_at (which also fires for the pickup+OTP flow) so
 * delivery-time math never accidentally includes a pickup order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('assigned_at')->nullable()->after('rider_id');
            $table->timestamp('picked_up_at')->nullable()->after('assigned_at');
            $table->timestamp('out_for_delivery_at')->nullable()->after('picked_up_at');
            $table->timestamp('delivered_at')->nullable()->after('out_for_delivery_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['assigned_at', 'picked_up_at', 'out_for_delivery_at', 'delivered_at']);
        });
    }
};
