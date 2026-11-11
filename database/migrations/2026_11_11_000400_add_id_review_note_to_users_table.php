<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identity verification (second panel revision): the admin's stated reason
 * for the final approve/reject decision on a buyer's or seller's ID. A
 * rejection already kept its reason (id_rejection_reason); an approval of an
 * account with an identity warning (face mismatch or low-confidence match,
 * ID details mismatch, possible duplicate) now needs one too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('id_review_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('id_review_note');
        });
    }
};
