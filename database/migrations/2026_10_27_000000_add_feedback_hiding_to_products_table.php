<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * A product that receives a bad review (1–2★) is hidden from buyers
 * automatically, and comes back only through good feedback (4–5★) —
 * App\Services\ProductFeedback. feedback_hidden_at is set and cleared by that
 * service alone; site_settings.feedback_restore_reviews is how many good
 * reviews it takes to outweigh one bad one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('feedback_hidden_at')->nullable()->index();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('feedback_restore_reviews')->default(1);
        });

        // SiteSetting::current() caches the row forever — drop it so the new column loads.
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('feedback_restore_reviews');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['feedback_hidden_at']);
            $table->dropColumn('feedback_hidden_at');
        });
    }
};
