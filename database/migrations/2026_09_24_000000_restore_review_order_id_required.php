<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * order_id was originally required, with a unique index on
 * [product_id, user_id, order_id] — the schema's intent was clearly "one
 * review per actual completed order," which correctly allows a repeat buyer
 * to review the same product again on a later purchase. A later migration
 * (2026_..._make_review_order_id_nullable, since folded away) made it
 * nullable, which in hindsight papered over a bug in ReviewController
 * rather than reflecting a real product decision: the only client that
 * calls that endpoint (resources/js/app.js reviewsSection()) never actually
 * sent an order_id, so the "must have purchased" check was silently
 * unreachable. Restoring NOT NULL now that the controller resolves a real
 * order server-side instead of trusting client input.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Any row left over from the buggy window has no real purchase to
        // point at — safe to remove rather than guess an order for it.
        DB::table('reviews')->whereNull('order_id')->delete();

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->change();
        });
    }
};
