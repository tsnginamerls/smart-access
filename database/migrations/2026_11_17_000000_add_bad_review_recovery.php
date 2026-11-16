<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A product hidden by a bad review needs a way back — while hidden nobody
 * can order it, so new good reviews hardly ever come (App\Services\ProductFeedback):
 *
 *   A. Re-review request: the seller explains the fix, the admin restores the
 *      product or keeps it hidden (product_feedback_appeals).
 *   B. Probation: after site_settings.feedback_auto_return_days (0 = off) the
 *      product returns by itself on probation; a bad review during probation
 *      hides it again and then only the admin can restore it.
 *   C. Warn mode (site_settings.feedback_mode = warn): a bad review keeps the
 *      product visible with a warning and ranks it lower instead of hiding it.
 *
 * products.feedback_cleared_at: bad reviews before this moment no longer
 * count (set when the admin restores or probation starts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('feedback_mode', 10)->default('hide');
            $table->unsignedTinyInteger('feedback_auto_return_days')->default(7);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('feedback_flagged_at')->nullable();
            $table->timestamp('feedback_cleared_at')->nullable();
            $table->timestamp('feedback_probation_until')->nullable();
            $table->boolean('feedback_admin_only')->default(false);
        });

        Schema::create('product_feedback_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->string('status', 10)->default('pending'); // pending | approved | rejected
            $table->text('admin_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_feedback_appeals');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['feedback_flagged_at', 'feedback_cleared_at', 'feedback_probation_until', 'feedback_admin_only']);
        });
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['feedback_mode', 'feedback_auto_return_days']);
        });
    }
};
