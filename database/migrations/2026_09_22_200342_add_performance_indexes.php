<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for columns that are hot-filtered on every page load but weren't
 * covered by a foreign key constraint (which is what auto-indexes a column
 * in Laravel — plain enum/string/boolean columns don't get one for free):
 *  - orders.status / orders.payment_status: filtered on nearly every buyer
 *    and admin dashboard render (BuyerOrders, AdminOverview, AdminAnalytics).
 *  - orders.paymongo_payment_intent_id: the lookup key for the PayMongo
 *    webhook handler — externally triggered, grows with every paid order.
 *  - users.role: filtered on every admin overview/analytics render.
 *  - users.is_rider + users.rider_status: filtered together when a seller
 *    assigns a delivery rider (RiderAssignmentService::findBestAvailableRider).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status');
            $table->index('payment_status');
            $table->index('paymongo_payment_intent_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('role');
            $table->index(['is_rider', 'rider_status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['payment_status']);
            $table->dropIndex(['paymongo_payment_intent_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_rider', 'rider_status']);
        });
    }
};
