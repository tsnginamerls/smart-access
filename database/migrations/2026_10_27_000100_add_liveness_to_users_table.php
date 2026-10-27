<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live face scan at registration (resources/js/face-scan.js): whether the
 * person passed the camera liveness check (blink + turn both ways) when the
 * selfie was taken — "passed", or "not_done" when they uploaded a photo
 * instead. NULL for accounts from before the scan existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('liveness_status', 20)->nullable();
            $table->timestamp('liveness_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['liveness_status', 'liveness_checked_at']);
        });
    }
};
