<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Commission management (panel revision). The platform keeps a percentage of
 * each item's subtotal (never of the delivery fee). The rate is the seller's
 * own override, else the site default, and it's copied onto every order item
 * when the order is placed (OrderItem::creating) so changing a rate never
 * rewrites past orders. Items placed before this existed keep NULL — no
 * commission — unless an admin applies the rate to them on purpose.
 *
 * commission_settlements records the commission a seller has settled with the
 * platform (paid in cash/GCash/bank, or deducted from a payout).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->default(5.00);
        });

        Schema::table('sellers', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('commission_amount', 10, 2)->nullable();
        });

        Schema::create('commission_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            // cash | gcash | bank | payout_deduction
            $table->string('method', 30);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->date('settled_on');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['seller_id', 'settled_on']);
        });

        // SiteSetting::current() caches the row forever — drop it so the new columns load.
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_settlements');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['commission_rate', 'commission_amount']);
        });

        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn('commission_rate');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('commission_rate');
        });
    }
};
