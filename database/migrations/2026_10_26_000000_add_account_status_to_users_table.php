<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Account management (panel revision): an admin can suspend (for a while or
 * until lifted), ban (permanent) or remove (soft delete) a buyer or seller
 * who breaks the Terms and Conditions. The current state lives on `users`;
 * every action — including automatic reputation sanctions — is kept in
 * `account_sanctions` as the history the admin can review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // active | suspended | banned
            $table->string('account_status', 20)->default('active')->index();
            $table->timestamp('suspended_until')->nullable();
            $table->text('account_status_reason')->nullable();
            $table->timestamp('account_status_changed_at')->nullable();
        });

        Schema::create('account_sanctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // warning | suspend | ban | remove | reinstate | restrict_selling | lift_selling_restriction
            $table->string('action', 40);
            $table->string('violation', 40)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('until')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('automatic')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_sanctions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_status']);
            $table->dropColumn(['account_status', 'suspended_until', 'account_status_reason', 'account_status_changed_at']);
        });
    }
};
