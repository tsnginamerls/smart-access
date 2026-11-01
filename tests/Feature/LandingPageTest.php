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
        $this->assertStringContainsString('From the maker to your table in 3 steps', $html);
        $this->assertStringContainsString('Shop local with confidence', $html);
    }

    public function test_it_is_in_bisaya_by_default(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Pamalit matag Lungsod')
            ->assertSee('Gikan sa tighimo hangtod sa imong lamesa sa 3 ka lakang')
            ->assertSee('Panahon karong ' . __('harvest.months', [], 'bsy')[now()->month])
            ->assertDontSee('home.how_title');
    }
}
