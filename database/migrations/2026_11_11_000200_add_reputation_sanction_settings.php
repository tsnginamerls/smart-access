<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seller reputation, second panel revision — made configurable on
 * Admin → Reviews (App\Services\SellerReputation):
 *   - reputation_negative_max_rating: a review of this many stars or fewer is
 *     negative (default 2 = 1–2★).
 *   - reputation_first_sanction / reputation_repeat_sanction: what happens
 *     when unresolved negative reviews reach the limit — the first time and
 *     every later time (warn | suspend | restrict_selling; default warning
 *     first, then suspension).
 *   - reputation_suspend_days: how long that suspension lasts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('reputation_negative_max_rating')->default(2);
            $table->string('reputation_first_sanction', 20)->default('warn');
            $table->string('reputation_repeat_sanction', 20)->default('suspend');
            $table->unsignedSmallInteger('reputation_suspend_days')->default(7);
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['reputation_negative_max_rating', 'reputation_first_sanction', 'reputation_repeat_sanction', 'reputation_suspend_days']);
        });
    }
};
