<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sellers already had a single free-text `address` column (still kept —
     * existing rows, and several public-facing views, read it directly) and
     * `municipality` (added in the rider work). These add the rest of a
     * proper structured address; Seller::fullAddress() composes all of it
     * (and Seller::save() keeps the legacy `address` column in sync, so
     * nothing that already displays it needs to change).
     */
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('purok')->nullable()->after('municipality');
            $table->string('street')->nullable()->after('purok');
            $table->string('barangay')->nullable()->after('street');
            $table->string('landmark')->nullable()->after('barangay');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['purok', 'street', 'barangay', 'landmark']);
        });
    }
};
