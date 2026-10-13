<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The installed-app (PWA) icons and favicon are the Smart Market logo, not placeholders. */
class AppIconsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_manifest_icon_exists_and_maskable_icons_are_declared(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);

        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path);
            [$w, $h] = getimagesize($path);
            $this->assertSame($icon['sizes'], "{$w}x{$h}", $icon['src']);
        }
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_the_tab_icon_is_a_simple_sm_mark_linked_on_every_page(): void
    {
        $svg = file_get_contents(public_path('favicon.svg'));
        $this->assertStringContainsString('>SM</text>', $svg);

        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertSame(3, unpack('v', substr($ico, 4, 2))[1], '16, 32 and 48 px');

        $html = $this->get(route('login'))->getContent();
        $this->assertStringContainsString('href="/favicon.svg"', $html);
        $this->assertStringNotContainsString('rel="icon" type="image/png" sizes="192x192"', $html, 'the full logo is never the tab icon');
    }

    public function test_the_favicon_is_a_real_icon_file(): void
    {
        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertGreaterThan(100, strlen($ico));
        $this->assertSame("\0\0\1\0", substr($ico, 0, 4), 'ICO header');
    }

    public function test_the_pages_link_the_icons_and_show_the_round_logo(): void
    {
        foreach ([route('home'), route('login')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('rel="manifest"', $html);
            $this->assertStringContainsString('href="/favicon.ico"', $html);
        }

        $this->assertMatchesRegularExpression('/images\/logo\.png"[^>]*rounded-full/s', $this->get(route('home'))->getContent());
    }
}
