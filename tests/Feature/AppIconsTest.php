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
