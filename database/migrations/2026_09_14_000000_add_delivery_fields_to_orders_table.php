<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Order-to-rider delivery simulation (panel feedback items 10-11).
     * Purely additive: every existing order row gets fulfillment_method =
     * 'pickup' via the column default, so the existing pickup+OTP flow in
     * SellerOrders.php is completely unaffected. delivery_status/rider_id
     * only ever get set on orders that explicitly opt into delivery at
     * checkout.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fulfillment_method')->default('pickup')->after('pickup_point_id'); // pickup | delivery
            $table->string('delivery_status')->nullable()->after('status'); // assigned | picked_up | out_for_delivery | delivered
            $table->foreignId('rider_id')->nullable()->after('delivery_status')->constrained('users')->nullOnDelete();
            $table->string('delivery_address')->nullable()->after('rider_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rider_id');
            $table->dropColumn(['fulfillment_method', 'delivery_status', 'delivery_address']);
        });
    }
};
