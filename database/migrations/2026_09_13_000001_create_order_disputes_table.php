<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // One dispute per order — enforced at the DB level, not just in
            // the Livewire component, since that's the actual guarantee.
            $table->unique('order_id');
            $table->foreignId('raised_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 500);
            $table->string('status')->default('open'); // open | resolved | dismissed
            $table->string('resolution_note', 500)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_disputes');
    }
};
