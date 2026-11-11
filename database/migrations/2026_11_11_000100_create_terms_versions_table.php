<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seller Terms and Conditions the admin edits and publishes (second panel
 * revision). Each published text is a version; sellers must accept the
 * newest one (users.terms_version) before using the seller pages again.
 * Until the first version is published, the built-in text in
 * lang/{en,bsy}/terms.php and config('terms.version') stay in use.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version', 30)->unique();
            $table->text('body_en');
            $table->text('body_bsy')->nullable();
            $table->string('change_note', 255);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_versions');
    }
};
