<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * IT-expert feedback: "the log in is not functional … the log in should be
 * at the side of register", and the seller sidebar's Orders link belongs
 * where Add Product was.
 */
class MobileLoginAndSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_log_in_and_register_side_by_side_in_the_header(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '#href="[^"]*/login"[^>]*>\s*' . preg_quote(__('nav.login'), '#') . '\s*</a>\s*<a href="[^"]*/register"#',
            $html,
        );
    }

    public function test_the_service_worker_never_serves_the_homepage_for_another_page(): void
    {
        $sw = file_get_contents(public_path('serviceworker.js'));

        $this->assertStringNotContainsString("caches.match('/')", $sw);
        // v6 or later (each later bump keeps this fix).
        $this->assertMatchesRegularExpression("/'smart-market-v([6-9]|\d{2,})'/", $sw);
    }

    public function test_seller_sidebar_lists_orders_before_add_product(): void
    {
        $sidebar = file_get_contents(resource_path('views/components/seller/sidebar.blade.php'));

        $this->assertLessThan(
            strpos($sidebar, "'seller.products.create'"),
            strpos($sidebar, "'seller.orders'"),
        );
    }
}
