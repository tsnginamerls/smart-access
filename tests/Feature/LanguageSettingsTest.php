<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Where the language is chosen and how it sticks:
 * - no Bisaya/English toggle on the login/register pages or in the
 *   dashboard top bar; instead a Language card on each role's Settings
 *   (and the rider dashboard),
 * - the choice survives logout (cookie) and follows a logged-in user to
 *   any device (users.locale).
 */
class LanguageSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): User
    {
        $user = User::factory()->create(['role' => 'seller']);
        Seller::create(['user_id' => $user->id, 'business_name' => 'Test Seller Co', 'lgu_verified' => true]);

        return $user;
    }

    public function test_login_and_register_pages_have_no_language_toggle(): void
    {
        foreach (['login', 'register', 'register.seller', 'password.forgot'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertDontSee(route('locale.switch', 'en'), false);
        }
    }

    public function test_the_dashboard_top_bar_has_no_language_toggle(): void
    {
        $this->actingAs($this->makeSeller())
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertDontSee(route('locale.switch', 'en'), false);
    }

    public function test_each_roles_settings_page_shows_the_language_card(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'buyer']);
        $rider->forceFill(['is_rider' => true])->save();

        $pages = [
            [$buyer, route('buyer.settings')],
            [$this->makeSeller(), route('seller.profile')],
            [$admin, route('admin.settings')],
            [$rider, route('rider.dashboard')],
        ];

        foreach ($pages as [$user, $url]) {
            $this->actingAs($user)
                ->withSession(['locale' => 'en'])
                ->get($url)
                ->assertOk()
                ->assertSee(__('nav.settings_language_heading', [], 'en'))
                ->assertSee(route('locale.switch', 'en'), false);
        }
    }

    public function test_switching_language_saves_it_to_the_account_and_a_cookie(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)
            ->get(route('locale.switch', 'en'))
            ->assertRedirect()
            ->assertCookie('locale', 'en');

        $this->assertSame('en', $buyer->fresh()->locale);
    }

    public function test_the_language_survives_logout_via_the_cookie(): void
    {
        // Logout wipes the session; the long-lived cookie keeps the choice.
        $this->withCookie('locale', 'en')
            ->get(route('login'))
            ->assertOk()
            ->assertSee(__('auth.welcome_back', [], 'en'));
    }

    public function test_a_logged_in_users_saved_language_applies_on_a_new_device(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $buyer->forceFill(['locale' => 'en'])->save();

        // No session locale and no cookie, as on a fresh phone.
        $this->actingAs($buyer)
            ->get(route('buyer.settings'))
            ->assertOk()
            ->assertSee(__('nav.settings_language_heading', [], 'en'));
    }

    public function test_bisaya_is_still_the_default_for_new_visitors(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(__('auth.welcome_back', [], 'bsy'));
    }

    public function test_the_seller_bottom_nav_profile_tab_opens_the_profile_hub(): void
    {
        $this->actingAs($this->makeSeller())
            ->withSession(['locale' => 'en'])
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('href="' . route('seller.profile') . '"', false);

        $this->actingAs($this->makeSeller())
            ->withSession(['locale' => 'en'])
            ->get(route('seller.profile'))
            ->assertOk()
            ->assertSee(__('seller.hub_orders_heading', [], 'en'))
            ->assertSee(route('seller.orders', ['filter' => 'ready']), false);
    }
}
