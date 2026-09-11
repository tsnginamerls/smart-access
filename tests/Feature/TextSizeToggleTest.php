<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Accessibility text-size toggle (panel feedback item 8). Session-based
 * preference, same pattern as the EN/BSY locale toggle (SetLocale +
 * LocaleController) — see SetTextSize + TextSizeController.
 */
class TextSizeToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_to_large_sets_the_session_value_and_redirects_back(): void
    {
        $response = $this->from('/')->get('/text-size/large');

        $response->assertRedirect('/');
        $this->assertSame('large', session('text_size'));
    }

    public function test_an_invalid_size_is_ignored_and_the_session_is_left_unchanged(): void
    {
        $this->withSession(['text_size' => 'normal'])
            ->from('/')
            ->get('/text-size/huge');

        $this->assertSame('normal', session('text_size'));
    }

    public function test_a_page_rendered_after_switching_to_large_carries_the_text_size_large_class(): void
    {
        $this->withSession(['text_size' => 'large']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('text-size-large', false);
    }

    public function test_a_page_rendered_with_the_default_session_does_not_carry_the_large_class(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('text-size-large', false);
    }
}
