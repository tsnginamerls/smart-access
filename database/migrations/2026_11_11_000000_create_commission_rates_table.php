<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Commission management, second panel revision: every commission rate is a
 * dated row — the marketplace default, a category rate or a seller rate —
 * with the date it takes effect and the admin who set it. The rows are the
 * change history; a rate can be scheduled for a future date. A category or
 * seller row with a NULL rate removes that override from its date on.
 *
 * The rates that were already in use (site_settings.commission_rate and
 * sellers.commission_rate) become the first rows, so nothing changes for
 * orders placed today. Those two columns stay and are kept in step with
 * the rate in effect (App\Services\Commission).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rates', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 20); // default | category | seller
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('rate', 5, 2)->nullable();
            $table->date('effective_from');
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope', 'effective_from']);
        });

        $start = '2026-10-26';
        $now = now();

        $default = DB::table('site_settings')->value('commission_rate');
        if ($default !== null) {
            DB::table('commission_rates')->insert([
                'scope' => 'default', 'rate' => $default, 'effective_from' => $start,
                'note' => 'Rate in use before the change history', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        DB::table('sellers')->whereNotNull('commission_rate')->orderBy('id')->get(['id', 'commission_rate'])
            ->each(fn ($s) => DB::table('commission_rates')->insert([
                'scope' => 'seller', 'seller_id' => $s->id, 'rate' => $s->commission_rate, 'effective_from' => $start,
                'note' => 'Rate in use before the change history', 'created_at' => $now, 'updated_at' => $now,
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rates');
    }
};
