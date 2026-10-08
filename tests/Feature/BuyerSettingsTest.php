<?php

namespace Tests\Feature;

use App\Livewire\BuyerOrders;
use App\Livewire\BuyerProfileForm;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "My Profile" bottom-nav tab → profile hub (buyer.settings): order-status
 * shortcuts, quick links, Logout, plus the Settings cards. Account &
 * Security (name/email/phone/password/avatar), a read-only ID verification
 * status card, and a language toggle. See BuyerProfileForm.
 */
class BuyerSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get(route('buyer.settings'))->assertRedirect(route('login'));
    }

    public function test_a_seller_cannot_access_the_buyer_settings_page(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)->get(route('buyer.settings'))->assertForbidden();
    }

    public function test_the_orders_page_has_a_settings_link(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->get(route('buyer.orders'));

        $response->assertOk();
        $response->assertSee(route('buyer.settings'), false);
    }

    public function test_the_settings_page_pre_fills_the_buyers_current_details(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Nena Cruz', 'phone' => '09171234567']);

        Livewire::actingAs($buyer)->test(BuyerProfileForm::class)
            ->assertSet('name', 'Nena Cruz')
            ->assertSet('phone', '09171234567');
    }

    public function test_a_buyer_can_update_their_name_and_phone(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Old Name', 'phone' => '09170000000']);

        Livewire::actingAs($buyer)->test(BuyerProfileForm::class)
            ->set('name', 'New Name')
            ->set('phone', '09171112222')
            ->call('save')
            ->assertSet('successMessage', __('buyer.settings_saved_toast'));

        $this->assertSame('New Name', $buyer->fresh()->name);
        $this->assertSame('09171112222', $buyer->fresh()->phone);
    }

    public function test_a_buyer_can_change_their_password(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)->test(BuyerProfileForm::class)
            ->set('new_password', 'NewSecure123!')
            ->set('confirm_password', 'NewSecure123!')
            ->call('save');

        $this->assertTrue(Hash::check('NewSecure123!', $buyer->fresh()->password));
    }

    public function test_name_is_required(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)->test(BuyerProfileForm::class)
            ->set('name', '')
            ->call('save')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_mismatched_password_confirmation_is_rejected(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)->test(BuyerProfileForm::class)
            ->set('new_password', 'newsecurepass')
            ->set('confirm_password', 'somethingelse')
            ->call('save')
            ->assertHasErrors(['confirm_password' => 'same']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['role' => 'buyer', 'email' => 'taken@example.com']);
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)->test(BuyerProfileForm::class)
            ->set('email', 'taken@example.com')
            ->call('save')
            ->assertHasErrors(['email' => 'unique']);
    }

    public function test_shows_verified_status(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'id_verification_status' => 'verified']);

        $response = $this->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertSee(__('buyer.settings_id_verified'));
    }

    public function test_shows_rejected_status_with_reason(): void
    {
        $buyer = User::factory()->create([
            'role' => 'buyer',
            'id_verification_status' => 'rejected',
            'id_rejection_reason' => 'Blurry photo, please resubmit.',
        ]);

        $response = $this->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertSee(__('buyer.settings_id_rejected'));
        $response->assertSee('Blurry photo, please resubmit.');
    }

    public function test_shows_pending_status(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'id_verification_status' => 'pending']);

        $response = $this->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertSee(__('buyer.settings_id_pending'));
    }

    public function test_the_settings_page_has_a_language_toggle(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertSee(route('locale.switch', 'bsy'), false);
        $response->assertSee(route('locale.switch', 'en'), false);
    }

    public function test_the_profile_page_shows_order_status_shortcuts_with_counts(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        foreach (['ready', 'ready', 'pending'] as $status) {
            Order::create(['buyer_id' => $buyer->id, 'status' => $status, 'subtotal' => 100, 'total' => 100]);
        }

        $response = $this->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertOk();
        // TikTok-style shortcuts: ready orders are "To Receive", pending "To Ship".
        $response->assertSee(route('buyer.orders', ['filter' => 'to_receive']), false);
        $response->assertSee(route('buyer.orders', ['filter' => 'to_ship']), false);
        $response->assertSee(route('buyer.orders', ['filter' => 'to_review']), false);
        $response->assertSee(route('buyer.orders'), false);
        $response->assertSee(__('buyer.profile_logout'));
    }

    public function test_the_profile_header_shows_the_following_count_linked_to_the_list(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        foreach (['Shop A', 'Shop B'] as $name) {
            $seller = \App\Models\Seller::create([
                'user_id' => User::factory()->create(['role' => 'seller'])->id,
                'business_name' => $name,
            ]);
            $buyer->followedSellers()->attach($seller->id);
        }

        $response = $this->withSession(['locale' => 'en'])->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertOk();
        $response->assertSeeInOrder(['>2<', 'Following'], false);
        $response->assertSee('href="#following"', false);
        $response->assertSee('id="following"', false);
    }

    public function test_the_orders_list_opens_pre_filtered_from_the_url(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $ready = Order::create(['buyer_id' => $buyer->id, 'status' => 'ready', 'subtotal' => 100, 'total' => 100]);
        $pending = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100]);

        // An older link with a raw status still lands on the matching tab.
        Livewire::withQueryParams(['filter' => 'ready'])
            ->actingAs($buyer)
            ->test(BuyerOrders::class)
            ->assertSet('filter', 'to_receive')
            ->assertSee($ready->order_number)
            ->assertDontSee($pending->order_number);
    }
}
