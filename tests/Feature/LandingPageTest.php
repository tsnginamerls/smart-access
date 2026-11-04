<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * The landing page (home.blade.php): hero search, real figures (never
 * made-up numbers), shop-by-town tiles with live product counts, and the
 * how-it-works / why-us sections in both languages.
 */
class LandingPageTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    public function test_it_shows_real_figures_town_counts_and_a_search_that_goes_to_the_catalog(): void
    {
        $cantilan = $this->seller(['municipality' => 'Cantilan']);
        $this->product($cantilan);
        $this->product($cantilan, ['name_en' => 'Suman']);
        $this->product($this->seller(['municipality' => 'Madrid']));
        // Not listed: inactive products and unverified sellers don't count.
        $this->product($cantilan, ['name_en' => 'Hidden', 'active' => false]);
        $unverified = $this->seller(['municipality' => 'Lanuza']);
        $unverified->forceFill(['lgu_verified' => false])->save();

        $html = $this->withSession(['locale' => 'en'])->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('action="' . route('catalog') . '"', $html);
        $this->assertStringContainsString('name="search"', $html);
        $this->assertMatchesRegularExpression('/data-count-target="2"[^>]*>2<\/p>\s*<p[^>]*>LGU-verified sellers/', $html);
        $this->assertMatchesRegularExpression('/data-count-target="3"[^>]*>3<\/p>\s*<p[^>]*>Local products/', $html);
        foreach (['Carrascal', 'Cantilan', 'Madrid', 'Carmen', 'Lanuza'] as $town) {
            $this->assertStringContainsString('?municipality=' . $town, $html);
        }
        $this->assertStringContainsString('2 products', $html);  // Cantilan
        $this->assertStringContainsString('1 product', $html);   // Madrid
        $this->assertStringContainsString('No products yet', $html);
        // Category tiles count only products buyers can see (not the inactive one).
        $this->assertStringContainsString('3 items', $html);
        $this->assertStringNotContainsString('4 items', $html);
        // Meet the makers: verified sellers with listed products, linked to their stall page.
        $this->assertStringContainsString('Meet the makers', $html);
        $this->assertStringContainsString(route('sellers.profile', $cantilan), $html);        $this->assertStringContainsString('From the maker to your table in 3 steps', $html);
        $this->assertStringContainsString('Shop local with confidence', $html);
    }

    public function test_the_cached_sections_still_render_from_a_serializing_cache_store(): void
    {
        // The array store used by tests never serializes; a real store does, and
        // cache.serializable_classes = false refuses cached models. Render twice
        // so the second request reads every home:* entry back from the store.
        config(['cache.default' => 'file']);
        \Illuminate\Support\Facades\Cache::flush();
        $cantilan = $this->seller(['municipality' => 'Cantilan']);
        $this->product($cantilan);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk()->assertSee(route('sellers.profile', $cantilan), false);

        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_it_is_in_bisaya_by_default(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Pamalit matag Lungsod')
            ->assertSee('Gikan sa tighimo hangtod sa imong lamesa sa 3 ka lakang')
            ->assertSee('Panahon karong ' . __('harvest.months', [], 'bsy')[now()->month])
            ->assertDontSee('home.how_title');
    }

    public function test_phones_get_a_portrait_hero_photo_instead_of_a_stretched_wide_one(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Below lg the hero is a tall column: a 4:5 crop at its natural shape, not the 16:9 photo blown up.
        $this->assertStringContainsString('media="(max-width: 1023px)"', $html);
        $this->assertStringContainsString('hero-bg-portrait-640.webp', $html);
        $this->assertStringContainsString('h-[125vw]', $html);
        $this->assertFileExists(public_path('images/hero-bg-portrait-640.webp'));
        $this->assertFileExists(public_path('images/hero-bg-portrait-864.webp'));
    }
}
