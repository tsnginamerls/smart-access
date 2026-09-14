<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * municipality: which of the five service-area towns this account
     * operates in. Used to auto-suggest a rider when a seller assigns one
     * (matching the rider's municipality against the seller's), and shown
     * on the admin Riders tab. Not security-sensitive — self-editable,
     * unlike is_rider itself.
     *
     * rider_status: available|busy|offline, self-toggled from the rider's
     * own dashboard. Only meaningful for is_rider accounts, but harmless
     * (and simpler than a nullable-only-for-riders column) to default for
     * everyone.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('municipality')->nullable()->after('is_rider');
            $table->string('rider_status')->default('available')->after('municipality');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['municipality', 'rider_status']);
        });
    }
};
