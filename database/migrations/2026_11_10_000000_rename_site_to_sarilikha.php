<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The system's name is now SariLikha ("SariLikha: Smart Market Access for
 * Small-Scale Entrepreneurs in CarCanMadCarLan"). Only rows still holding the
 * old default name are changed — a name an admin typed in Admin → Settings is
 * left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('Smart Market', 'SariLikha');
    }

    public function down(): void
    {
        $this->rename('SariLikha', 'Smart Market');
    }

    private function rename(string $from, string $to): void
    {
        if (! Schema::hasTable('site_settings')) {
            return;
        }

        DB::table('site_settings')->where('site_name', $from)->update(['site_name' => $to]);

        if (Schema::hasColumn('site_settings', 'footer_text')) {
            DB::table('site_settings')->where('footer_text', $from)->update(['footer_text' => $to]);
        }

        // SiteSetting::current() caches the row forever.
        Cache::forget('site_settings');
    }
};
