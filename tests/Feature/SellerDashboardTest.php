<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The seller dashboard 500'd in production because a pending OrderItem's
 * parent Order had been soft-deleted (Order uses SoftDeletes) — the view
 * calls $item->order->order_number and ->order->buyer->name directly, so a
 * null relation crashed the whole page. SellerDashboard and SellerOrders now
 * both filter those items out at the query level (whereHas('order')).
 */
class SellerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): array
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'lgu_verified' => true, 'capacity_status' => 'available']);

        return [$sellerUser, $seller];
    }

    private function makeProduct(Seller $seller): Product
    {
        $category = Category::create(['name_en' => 'Test', 'name_fil' => 'Test', 'name_bisaya' => 'Test', 'slug' => 'test-' . uniqid()]);
        $barangay = Barangay::create(['name' => 'Test Barangay', 'municipality' => 'Test', 'province' => 'Test']);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'barangay_id' => $barangay->id,
            'name_en' => 'Test Product', 'name_fil' => 'Test', 'name_bisaya' => 'Test',
            'description_en' => 'x', 'price' => 100, 'stock' => 3, 'active' => true, 'unit' => 'piece',
        ]);
    }

    public function test_dashboard_renders_for_a_brand_new_seller_with_no_data(): void
    {
        [$sellerUser] = $this->makeSeller();

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->assertOk()
            ->assertSee('No products yet')
            ->assertSee('All caught up');
    }

    public function test_dashboard_renders_for_seller_with_products_and_completed_orders(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller);

        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'completed', 'payment_method' => 'cod',
            'payment_status' => 'paid', 'subtotal' => 100, 'total' => 100, 'completed_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->assertOk();
    }

    public function test_dashboard_does_not_crash_or_show_a_pending_item_whose_order_was_deleted(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller);

        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending', 'payment_method' => 'cod',
            'payment_status' => 'unpaid', 'subtotal' => 65, 'total' => 65,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 65, 'subtotal' => 65, 'seller_status' => 'pending',
        ]);

        $order->delete(); // soft-delete, orphaning the still-pending OrderItem

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerDashboard::class)
            ->assertOk()
            ->assertSee('All caught up'); // the orphaned item must not appear
    }

    public function test_seller_orders_page_does_not_crash_on_a_deleted_order(): void
    {
        [$sellerUser, $seller] = $this->makeSeller();
        $product = $this->makeProduct($seller);

        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => 'pending', 'payment_method' => 'cod',
            'payment_status' => 'unpaid', 'subtotal' => 65, 'total' => 65,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 65, 'subtotal' => 65, 'seller_status' => 'pending',
        ]);

        $order->delete();

        Livewire::actingAs($sellerUser)
            ->test(\App\Livewire\SellerOrders::class)
            ->assertOk();
    }
}
