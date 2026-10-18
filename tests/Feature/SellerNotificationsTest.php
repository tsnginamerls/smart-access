<?php

namespace Tests\Feature;

use App\Livewire\SellerNotifications;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Seller bottom-nav "Notifications" tab (layouts.dashboard) — a merged feed
 * of new orders awaiting confirmation, unread buyer messages, and low-stock
 * products. See SellerNotifications. Mirrors BuyerNotificationsTest.
 */
class SellerNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co', 'lgu_verified' => true]);

        return [$sellerUser, $seller];
    }

    private function makeProduct(Seller $seller, string $name = 'Test Product', int $stock = 10): Product
    {
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => $name, 'price' => 100, 'stock' => $stock, 'active' => true,
        ]);
    }

    public function test_shows_a_new_order_awaiting_confirmation(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Maria Santos']);
        $product = $this->makeProduct($seller, 'Bibingka');
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 2, 'unit_price' => 50, 'subtotal' => 100, 'seller_status' => 'pending',
        ]);

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        // What was ordered, by name — not the order code.
        $component->assertSee('Bibingka ×2')->assertSee('Maria Santos')->assertDontSee($order->order_number);
    }

    public function test_a_cancelled_order_is_not_shown_and_does_not_break_the_page(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct($seller);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'cancelled', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'pending',
        ]);

        $this->actingAs($sellerUser)->get(route('seller.notifications'))
            ->assertOk()
            ->assertDontSee($order->order_number);
    }

    public function test_does_not_show_an_order_already_confirmed(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct($seller);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'confirmed', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'confirmed',
        ]);

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        $component->assertDontSee($order->order_number);
    }

    public function test_a_multi_item_order_from_the_same_seller_appears_only_once(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $productA = $this->makeProduct($seller, 'Product A');
        $productB = $this->makeProduct($seller, 'Product B');
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 200, 'total' => 200]);
        foreach ([$productA, $productB] as $p) {
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $p->id, 'seller_id' => $seller->id,
                'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'pending',
            ]);
        }

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        $this->assertSame(1, $component->viewData('items')->where('type', 'new_order')->count());
    }

    public function test_shows_an_unread_buyer_message(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Juan Dela Cruz']);
        $conversation = Conversation::create(['buyer_id' => $buyer->id, 'seller_id' => $seller->id]);
        Message::create(['conversation_id' => $conversation->id, 'sender_id' => $buyer->id, 'body' => 'Available pa po ba?', 'type' => 'text']);

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        $component->assertSee('Juan Dela Cruz')->assertSee('Available pa po ba?');
    }

    public function test_shows_a_low_stock_product(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller, 'Nearly Sold Out Item', stock: 3);

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        $component->assertSee('Nearly Sold Out Item');
    }

    public function test_does_not_show_a_fully_sold_out_product(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller, 'Sold Out Item', stock: 0);

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        $component->assertDontSee('Sold Out Item');
    }

    public function test_does_not_show_a_well_stocked_product(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller, 'Well Stocked Item', stock: 50);

        $component = Livewire::actingAs($sellerUser)->test(SellerNotifications::class);

        $component->assertDontSee('Well Stocked Item');
    }

    public function test_empty_state_shown_when_nothing_new(): void
    {
        [$sellerUser] = $this->makeSeller();

        $response = $this->actingAs($sellerUser)->get(route('seller.notifications'));

        $response->assertOk();
        $response->assertSee(__('seller.notif_empty_title'));
    }

    // ---- Access control ----

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get(route('seller.notifications'))->assertRedirect(route('login'));
    }

    public function test_a_buyer_cannot_access_the_seller_notifications_page(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->get(route('seller.notifications'))->assertForbidden();
    }

    // ---- Bottom app nav (layouts.dashboard) ----

    public function test_a_seller_sees_the_bottom_nav_with_a_badge(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $product = $this->makeProduct($seller);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'pending',
        ]);

        $response = $this->actingAs($sellerUser)->get(route('seller.dashboard'));

        $response->assertSee(__('seller.nav_home'));
        $response->assertSee(__('seller.nav_products'));
        $response->assertSee(__('seller.nav_notifications'));
        $response->assertSee(__('seller.nav_profile'));
        $response->assertSee('bg-danger-500', false); // the unread-count badge element
    }

    public function test_an_admin_does_not_see_the_seller_bottom_nav(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertDontSee(__('seller.nav_notifications'));
    }
}
