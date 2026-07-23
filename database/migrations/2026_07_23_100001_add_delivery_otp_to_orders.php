<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_otp', 6)->nullable()->after('completed_at');
            $table->timestamp('delivery_otp_expires_at')->nullable()->after('delivery_otp');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_otp', 'delivery_otp_expires_at']);
        });
    }
};
