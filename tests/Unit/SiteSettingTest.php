<?php

namespace Tests\Unit;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regression test for a real production bug: SiteSetting::current() used to
 * call firstOrCreate(['id' => 1], ...), but 'id' isn't fillable so create()
 * silently dropped it. Every time the forever-cache went cold (a deploy, a
 * cache:clear, or simply the saved() hook forgetting the key right after an
 * update), the "find id 1" search failed and a brand new row was inserted —
 * so a just-saved setting (like an uploaded logo) would appear to revert on
 * the very next page load, because that load read back a fresh blank row
 * instead of the one that was just updated.
 */
class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_reuses_the_same_row_across_cache_cold_calls(): void
    {
        $first = SiteSetting::current();
        $first->update(['logo_path' => 'branding/logo.png']);

        // The saved() hook forgets the cache key on every update — simulate
        // an additional cold cache (e.g. a deploy) on top of that.
        Cache::forget('site_settings');

        $second = SiteSetting::current();

        $this->assertSame($first->id, $second->id);
        $this->assertSame('branding/logo.png', $second->logo_path);
        $this->assertSame(1, DB::table('site_settings')->count());
    }

    public function test_current_creates_exactly_one_row_when_table_is_empty(): void
    {
        DB::table('site_settings')->delete();
        Cache::forget('site_settings');

        SiteSetting::current();
        SiteSetting::current();

        $this->assertSame(1, DB::table('site_settings')->count());
    }
}
