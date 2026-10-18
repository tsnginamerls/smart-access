<?php

namespace Tests\Feature;

use App\Livewire\BuyerNotifications;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bottom-nav "Notifications" tab (layouts.app) — a merged feed of unread
 * seller messages and seller-confirmed orders. See BuyerNotifications.
 */
class BuyerNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeConversation(User $buyer, string $sellerName = 'Test Seller Co'): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller', 'name' => $sellerName]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => $sellerName]);
        $conversation = Conversation::create(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);

        return [$conversation, $sellerUser];
    }

    public function test_shows_a_conversation_with_an_unread_message_from_the_seller(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$conversation, $sellerUser] = $this->makeConversation($buyer, 'Aling Nena Store');
        Message::create(['conversation_id' => $conversation->id, 'sender_id' => $sellerUser->id, 'body' => 'Hello po', 'type' => 'text']);

        $component = Livewire::actingAs($buyer)->test(BuyerNotifications::class);

        $component->assertSee('Aling Nena Store')->assertSee('Hello po');
    }

    public function test_does_not_show_a_conversation_with_no_unread_messages(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$conversation, $sellerUser] = $this->makeConversation($buyer, 'Read Already Store');
        Message::create([
            'conversation_id' => $conversation->id, 'sender_id' => $sellerUser->id,
            'body' => 'Already seen', 'type' => 'text', 'read_at' => now(),
        ]);

        $component = Livewire::actingAs($buyer)->test(BuyerNotifications::class);

        $component->assertDontSee('Read Already Store');
    }

    public function test_does_not_show_the_buyers_own_unread_sent_messages(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$conversation] = $this->makeConversation($buyer, 'My Own Message Store');
        Message::create([
            'conversation_id' => $conversation->id, 'sender_id' => $buyer->id,
            'body' => 'Sent by me', 'type' => 'text',
        ]);

        $component = Livewire::actingAs($buyer)->test(BuyerNotifications::class);

        $component->assertDontSee('My Own Message Store');
    }

    public function test_shows_an_order_the_seller_has_confirmed(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'confirmed',
            'subtotal' => 100, 'total' => 100,
        ]);
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Stall']);
        $category = \App\Models\Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true]);
        $product = \App\Models\Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Puto', 'price' => 50, 'stock' => 9, 'active' => true]);
        \App\Models\OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id, 'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'confirmed']);

        $component = Livewire::actingAs($buyer)->test(BuyerNotifications::class);

        $component->assertSee('Puto ×2')->assertDontSee($order->order_number);
    }

    public function test_does_not_show_a_still_pending_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending',
            'subtotal' => 100, 'total' => 100,
        ]);

        $component = Livewire::actingAs($buyer)->test(BuyerNotifications::class);

        $component->assertDontSee($order->order_number);
    }

    public function test_empty_state_shown_when_nothing_new(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->get(route('buyer.notifications'));

        $response->assertOk();
        $response->assertSee(__('buyer.notif_empty_title'));
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get(route('buyer.notifications'))->assertRedirect(route('login'));
    }

    public function test_a_seller_cannot_access_the_buyer_notifications_page(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)->get(route('buyer.notifications'))->assertForbidden();
    }

    // ---- Bottom app nav (layouts.app) ----

    public function test_a_buyer_sees_the_bottom_nav_with_an_unread_message_badge(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        [$conversation, $sellerUser] = $this->makeConversation($buyer);
        Message::create(['conversation_id' => $conversation->id, 'sender_id' => $sellerUser->id, 'body' => 'Hi', 'type' => 'text']);

        $response = $this->actingAs($buyer)->get(route('buyer.dashboard'));

        $response->assertSee(__('buyer.nav_home'));
        $response->assertSee(__('buyer.nav_notifications'));
        $response->assertSee('bg-danger-500', false); // the unread-count badge element
    }

    public function test_a_guest_does_not_see_the_bottom_nav(): void
    {
        $response = $this->get(route('home'));

        $response->assertDontSee(__('buyer.nav_notifications'));
    }

    public function test_a_seller_does_not_see_the_buyer_bottom_nav(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $response = $this->actingAs($seller)->get(route('home'));

        $response->assertDontSee(__('buyer.nav_notifications'));
    }

    public function test_the_bottom_navs_my_profile_tab_points_to_the_profile_page(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->get(route('buyer.dashboard'));

        $response->assertSee(route('buyer.settings'), false);
    }

    /**
     * Regression: the top-nav avatar dropdown (which held Logout) is hidden
     * for buyers on mobile/tablet, so the My Profile page (the bottom nav's
     * profile tab) must carry Logout instead.
     */
    public function test_the_profile_page_has_a_logout_button_for_when_the_dropdown_is_hidden(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $response = $this->actingAs($buyer)->get(route('buyer.settings'));

        $response->assertOk();
        $response->assertSee(__('buyer.profile_logout'));
        $response->assertSee(route('logout'), false);
    }
}
