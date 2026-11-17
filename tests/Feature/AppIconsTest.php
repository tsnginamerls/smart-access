<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The installed-app (PWA) icons and favicon are the SariLikha logo, not placeholders. */
class AppIconsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_manifest_icon_exists_and_maskable_icons_are_declared(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);

        foreach ($manifest['icons'] as $icon) {
            $this->assertStringContainsString('?v=', $icon['src'], 'icons are versioned so a new logo shows at once');
            $path = public_path(ltrim(parse_url($icon['src'], PHP_URL_PATH), '/'));
            $this->assertFileExists($path);
            [$w, $h] = getimagesize($path);
            $this->assertSame($icon['sizes'], "{$w}x{$h}", $icon['src']);
        }
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_the_tab_icon_is_the_logo_linked_on_every_page(): void
    {
        $this->assertFileDoesNotExist(public_path('favicon.svg'), 'no more "SM" mark');
        foreach (['favicon-32x32', 'favicon-96x96'] as $name) {
            [$w, $h] = getimagesize(public_path("images/icons/{$name}.png"));
            $this->assertSame($w, $h, $name);
        }

        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertSame(3, unpack('v', substr($ico, 4, 2))[1], '16, 32 and 48 px');

        $html = $this->get(route('login'))->getContent();
        $this->assertMatchesRegularExpression('#href="[^"]*/images/icons/favicon-32x32\.png\?v=\d+"#', $html);
        $this->assertStringNotContainsString('favicon.svg', $html);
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
            $this->assertMatchesRegularExpression('#href="[^"]*/favicon\.ico\?v=\d+"#', $html);
        }

        $this->assertMatchesRegularExpression('/images\/logo\.png\?v=\d+"[^>]*rounded-full/s', $this->get(route('home'))->getContent());
    }

    public function test_auth_pages_and_the_offline_page_show_the_logo_not_an_sm_badge(): void
    {
        foreach ([route('login'), route('register')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('images/logo.png', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/>\s*SM\s*</', $html, $url);
        }

        $offline = view('vendor.laravelpwa.offline')->render();
        $this->assertStringContainsString('src="data:image/png;base64,', $offline);
        $this->assertStringNotContainsString('>SM<', $offline);
    }

    public function test_the_logo_files_are_built_from_the_sarilikha_source(): void
    {
        $this->assertFileExists(resource_path('brand/sarilikha-logo.png'));
        [$w, $h] = getimagesize(public_path('images/logo.png'));
        $this->assertSame([512, 512], [$w, $h], 'square emblem for the round badge');
        [$fw, $fh] = getimagesize(public_path('images/logo-full.png'));
        $this->assertGreaterThan($fw, $fh, 'the full logo has the wording under the emblem');
        $this->assertStringContainsString('images/logo.png?v=', brand_asset('images/logo.png'));
    }
}
