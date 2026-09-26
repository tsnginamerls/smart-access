<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A flat, automatically-estimated delivery fee (see App\Support\
 * DeliveryFeeCalculator) charged to the buyer on delivery orders, folded
 * into orders.total (BuyerCart::checkout()) alongside the item subtotal.
 * Deliberately NOT part of order_items.subtotal — seller-facing revenue
 * figures (SellerDashboard) sum order_items.subtotal specifically so a
 * delivery fee, which belongs to logistics rather than the seller, never
 * inflates what a seller sees as their own earnings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('delivery_fee', 10, 2)->default(0)->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivery_fee');
        });
    }
};
