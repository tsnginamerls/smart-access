<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Evidence from the live face scan (resources/js/face-scan.js), for the
 * admin's review — App\Services\LivenessEvidence:
 *   selfie_liveness_frames — private-disk paths of one photo per random step
 *                            (deleted 90 days after the ID is approved, or
 *                            when the account is removed)
 *   selfie_liveness_meta   — the browser's summary: steps asked/passed, time
 *                            per step, quality hints, model, browser, consent
 * Both are client-reported: evidence for a human, never a decision.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('selfie_liveness_frames')->nullable();
            $table->json('selfie_liveness_meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['selfie_liveness_frames', 'selfie_liveness_meta']);
        });
    }
};
