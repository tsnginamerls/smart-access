<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Government-ID verification at registration. Buyers previously had zero
 * identity check; sellers had business docs (DTI cert etc.) but nothing
 * tying the account to a real person either. This adds a required ID
 * upload + admin review step for both roles, so admin has a way to spot
 * a scammer/fake account before they can transact.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('id_type')->nullable()->after('avatar');
            $table->string('id_number')->nullable()->after('id_type');
            // Stored on the private 'local' disk (storage/app/private), NOT the
            // public disk — a government ID scan should never be reachable by a
            // guessable public URL. Served to admins only via an authenticated route.
            $table->string('id_document_path')->nullable()->after('id_number');
            $table->string('id_verification_status')->default('unverified')->after('id_document_path');
            $table->timestamp('id_verified_at')->nullable()->after('id_verification_status');
            $table->foreignId('id_verified_by')->nullable()->after('id_verified_at')
                ->constrained('users')->nullOnDelete();
            $table->string('id_rejection_reason')->nullable()->after('id_verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_verified_by');
            $table->dropColumn([
                'id_type', 'id_number', 'id_document_path',
                'id_verification_status', 'id_verified_at', 'id_rejection_reason',
            ]);
        });
    }
};
