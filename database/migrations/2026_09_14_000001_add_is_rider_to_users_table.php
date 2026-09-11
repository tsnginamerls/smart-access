<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A rider is a flag on an existing account (typically a buyer), not a
     * new entry in the users.role enum — see the "Rider role shape" note
     * in CLAUDE.md / the feature implementation guide. Keeps the blast
     * radius small: role middleware, isBuyer()/isSeller()/isAdmin(), and
     * every registration form are all completely unaffected. Admin-only,
     * toggled from /admin/buyers — no public "become a rider" signup.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_rider')->default(false)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_rider');
        });
    }
};
