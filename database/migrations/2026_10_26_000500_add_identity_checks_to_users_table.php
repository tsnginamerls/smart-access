<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identity verification with face recognition + duplicate account detection
 * (panel revision).
 *
 * face_* — result of comparing the face on the ID (front) with the selfie
 * (face-api.js in the browser: at registration, then re-run by the admin on
 * the stored files, which is the result that counts). face_descriptor is the
 * selfie's 128-number face signature, used only to spot the same face on
 * another account.
 *
 * id_number_normalized / *_hash — let DuplicateAccountDetector find an ID
 * number or the exact same photo already used by another account.
 * account_duplicate_flags — possible duplicates for the admin to review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('face_match_score', 5, 2)->nullable();
            // match | mismatch | no_face | unchecked
            $table->string('face_match_status', 20)->nullable();
            // registration | admin
            $table->string('face_match_source', 20)->nullable();
            $table->timestamp('face_checked_at')->nullable();
            $table->text('face_descriptor')->nullable();
            $table->string('id_number_normalized', 60)->nullable()->index();
            $table->string('id_document_hash', 64)->nullable()->index();
            $table->string('selfie_hash', 64)->nullable()->index();
        });

        Schema::create('account_duplicate_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matched_user_id')->constrained('users')->cascadeOnDelete();
            // same_id_number | same_id_photo | same_selfie | same_face | same_name_town | same_email_inbox | same_business
            $table->string('reason', 30);
            $table->string('detail')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'matched_user_id', 'reason']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_duplicate_flags');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['id_number_normalized']);
            $table->dropIndex(['id_document_hash']);
            $table->dropIndex(['selfie_hash']);
            $table->dropColumn([
                'face_match_score', 'face_match_status', 'face_match_source', 'face_checked_at', 'face_descriptor',
                'id_number_normalized', 'id_document_hash', 'selfie_hash',
            ]);
        });
    }
};
