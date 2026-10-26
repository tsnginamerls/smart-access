<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Seller reputation management (panel revision): negative reviews become
 * strikes, verified positive reviews offset them, and reaching the strike
 * limit restricts selling (listings hidden) until it's lifted. See
 * App\Services\SellerReputation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->timestamp('selling_restricted_at')->nullable();
            $table->text('selling_restriction_reason')->nullable();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            // Positive (4-5★) reviews needed to clear one negative (1-2★) review — 5 to 10.
            $table->unsignedTinyInteger('reputation_offset_reviews')->default(5);
            // Active strikes that restrict selling.
            $table->unsignedTinyInteger('reputation_strike_limit')->default(3);
        });

        Schema::table('reviews', function (Blueprint $table) {
            // An admin hiding a review (approved = false) records who and why.
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->string('moderation_note')->nullable();
        });

        // SiteSetting::current() caches the row forever — drop it so the new columns load.
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn(['moderated_at', 'moderation_note']);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['reputation_offset_reviews', 'reputation_strike_limit']);
        });

        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['selling_restricted_at', 'selling_restriction_reason']);
        });
    }
};
