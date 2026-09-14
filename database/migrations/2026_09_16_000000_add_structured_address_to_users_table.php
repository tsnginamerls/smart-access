<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buyers had no address at all before this — only a free-text box typed
     * fresh at every checkout. These give a buyer a saved default address
     * (purok/street/barangay — municipality already exists on this table
     * from the rider work) that checkout can pre-fill from, still editable
     * per order. All nullable: existing accounts have none of this yet and
     * can't be forced to backfill it.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('purok')->nullable()->after('municipality');
            $table->string('street')->nullable()->after('purok');
            $table->string('barangay')->nullable()->after('street');
            $table->string('landmark')->nullable()->after('barangay');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['purok', 'street', 'barangay', 'landmark']);
        });
    }
};
