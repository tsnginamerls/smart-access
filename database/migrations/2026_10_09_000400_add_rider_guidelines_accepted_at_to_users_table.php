<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rider guidelines (helmet, attire, ID, courtesy, food handling, traffic,
 * no smoking/alcohol, exact cash) must be accepted once before a rider can
 * go online (RiderDashboard::acceptGuidelines() / setAvailability()).
 *
 * Riders who are online right now haven't accepted them yet, so they're set
 * offline. That keeps "only riders who accepted get deliveries" true without
 * touching the assignment query: setAvailability() is the only way to become
 * available again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('rider_guidelines_accepted_at')->nullable();
        });

        DB::table('users')
            ->where('is_rider', true)
            ->where('rider_status', '!=', 'offline')
            ->update(['rider_status' => 'offline']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('rider_guidelines_accepted_at');
        });
    }
};
