<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ID details check (GCash-style e-KYC): the text on the uploaded ID front is
 * read (OCR, resources/js/id-check.js) and the typed ID number and name are
 * compared with it. id_ocr_status / id_name_status: match | mismatch |
 * unreadable | unchecked; id_ocr_source: registration | admin (the admin's
 * re-check on the stored photo is the one that counts). NULL = registered
 * before the check existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('id_ocr_status', 20)->nullable();
            $table->string('id_name_status', 20)->nullable();
            $table->string('id_ocr_source', 20)->nullable();
            $table->timestamp('id_ocr_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['id_ocr_status', 'id_name_status', 'id_ocr_source', 'id_ocr_checked_at']);
        });
    }
};
