<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Product listing review (panel revision: "products displayed must be
 * realistic, valid and relevant"). New listings wait for an admin
 * (listing_status = pending) while site_settings.listing_review_enabled is on;
 * an admin can reject any listing with a note the seller sees. Every listing
 * that already exists stays approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // approved | pending | rejected
            $table->string('listing_status', 20)->default('approved')->index();
            $table->text('listing_note')->nullable();
            $table->foreignId('listing_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('listing_reviewed_at')->nullable();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('listing_review_enabled')->default(true);
        });

        // SiteSetting::current() caches the row forever — drop it so the new columns load.
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('listing_review_enabled');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('listing_reviewed_by');
            $table->dropIndex(['listing_status']);
            $table->dropColumn(['listing_status', 'listing_note', 'listing_reviewed_at']);
        });
    }
};
