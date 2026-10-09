<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Marketplace map and the pin picker: tap-to-focus, per-error location help, quick-then-precise locating. */
class MapsBehaviourTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_marketplace_map_focuses_sellers_from_the_list(): void
    {
        $html = $this->get(route('marketplace.map'))->assertOk()->getContent();

        $this->assertStringContainsString('@click="focusSeller(seller)"', $html);
        $this->assertStringContainsString("scrollIntoView({ behavior: 'smooth', block: 'center' })", $html);
        $this->assertStringContainsString(__('map.no_map_pin'), $html);
        $this->assertStringContainsString('"geoDenied"', $html);
    }

    public function test_the_built_map_script_unclusters_and_fits_all_sellers(): void
    {
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $js = file_get_contents(public_path('build/' . $manifest['resources/js/map.js']['file']));

        $this->assertStringContainsString('zoomToShowLayer', $js);
        $this->assertStringContainsString('fitBounds', $js);
        $this->assertStringContainsString('smLocate', $js);
    }

    public function test_the_pin_picker_explains_each_location_failure(): void
    {
        $html = $this->get(route('register'))->assertOk()->getContent();

        foreach (['geo_denied', 'geo_unavailable', 'geo_timeout', 'locating', 'pin_center'] as $key) {
            $this->assertStringContainsString(e(__("location.{$key}")), $html, $key);
        }
        $this->assertStringContainsString('enableHighAccuracy: false', $html);
    }
}
