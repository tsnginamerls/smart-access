<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Self-service rider application (separate from the admin-only
            // "Make Rider" shortcut, which never touches these columns and
            // leaves them null forever — is_rider only flips true here once
            // an application is approved, so a pending/rejected applicant
            // never shows up as an assignable rider in the meantime).
            $table->string('vehicle_type')->nullable()->after('rider_status');
            $table->string('drivers_license_path')->nullable()->after('vehicle_type');
            $table->string('vehicle_or_cr_path')->nullable()->after('drivers_license_path');

            // Distinct from both id_verification_status (the government-ID
            // check every account goes through) and rider_status (a rider's
            // own online/offline availability) — this is specifically
            // "did admin approve this account to actually be a rider".
            // Null means "never applied" (covers every existing account,
            // including ones made a rider via the admin toggle).
            $table->string('rider_application_status')->nullable()->after('vehicle_or_cr_path');
            $table->string('rider_application_rejection_reason')->nullable()->after('rider_application_status');
            $table->foreignId('rider_application_reviewed_by')->nullable()->after('rider_application_rejection_reason')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('rider_application_reviewed_at')->nullable()->after('rider_application_reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rider_application_reviewed_by');
            $table->dropColumn([
                'vehicle_type',
                'drivers_license_path',
                'vehicle_or_cr_path',
                'rider_application_status',
                'rider_application_rejection_reason',
                'rider_application_reviewed_at',
            ]);
        });
    }
};
