<?php

namespace Tests\Feature;

use App\Livewire\AdminDisputes;
use App\Livewire\BuyerOrderDetail;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Lightweight dispute/report flow (panel roadmap §2.1, phase 7 of
 * feature-implementation-guide.md): a buyer can flag a completed or
 * cancelled order, and an admin resolves or dismisses it.
 */
class OrderDisputeTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): Seller
    {
        $sellerUser = User::factory()->create(['role' => 'seller']);

        return Seller::create(['user_id' => $sellerUser->id, 'lgu_verified' => true, 'capacity_status' => 'available']);
    }

    private function makeProduct(Seller $seller): Product
    {
        $category = Category::create([
            'name_en' => 'Test', 'slug' => 'test-' . uniqid(), 'type' => 'other',
        ]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Test Product', 'price' => 100, 'stock' => 10, 'active' => true,
        ]);
    }

    private function makeOrder(User $buyer, Seller $seller, Product $product, string $status): Order
    {
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => $status, 'payment_method' => 'cod',
            'payment_status' => 'paid', 'subtotal' => 100, 'total' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);

        return $order;
    }

    public function test_buyer_can_file_a_dispute_on_a_completed_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'completed');

        Livewire::actingAs($buyer)
            ->test(BuyerOrderDetail::class, ['order' => $order])
            ->set('disputeReason', 'The item arrived damaged and unusable.')
            ->call('fileDispute')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('order_disputes', [
            'order_id' => $order->id,
            'raised_by' => $buyer->id,
            'status' => 'open',
        ]);
    }

    public function test_dispute_reason_is_required_and_has_a_minimum_length(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'completed');

        Livewire::actingAs($buyer)
            ->test(BuyerOrderDetail::class, ['order' => $order])
            ->set('disputeReason', 'too short')
            ->call('fileDispute')
            ->assertHasErrors(['disputeReason' => 'min']);

        $this->assertDatabaseCount('order_disputes', 0);
    }

    public function test_a_buyer_cannot_file_a_second_dispute_on_the_same_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'completed');

        OrderDispute::create([
            'order_id' => $order->id, 'raised_by' => $buyer->id,
            'reason' => 'First report about a missing item.',
        ]);

        $component = Livewire::actingAs($buyer)->test(BuyerOrderDetail::class, ['order' => $order->fresh()]);

        $this->assertFalse($component->instance()->canFileDispute());
        $this->assertDatabaseCount('order_disputes', 1);
    }

    public function test_a_dispute_cannot_be_filed_on_a_pending_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'pending');

        Livewire::actingAs($buyer)
            ->test(BuyerOrderDetail::class, ['order' => $order])
            ->set('disputeReason', 'Trying to report a still-pending order.')
            ->call('fileDispute')
            ->assertForbidden();

        $this->assertDatabaseCount('order_disputes', 0);
    }

    public function test_only_the_buyer_who_placed_the_order_can_view_it_to_file_a_dispute(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $otherBuyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'completed');

        $this->actingAs($otherBuyer)
            ->get(route('buyer.order-detail', $order))
            ->assertForbidden();
    }

    public function test_admin_can_resolve_a_dispute_with_a_note(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'completed');

        $dispute = OrderDispute::create([
            'order_id' => $order->id, 'raised_by' => $buyer->id,
            'reason' => 'Item was the wrong size.',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminDisputes::class)
            ->call('viewDispute', $dispute->id)
            ->call('startResolution', 'resolve')
            ->set('resolutionNote', 'Replacement sent to the buyer free of charge.')
            ->call('submitResolution')
            ->assertHasNoErrors();

        $dispute->refresh();
        $this->assertSame('resolved', $dispute->status);
        $this->assertSame($admin->id, $dispute->resolved_by);
        $this->assertNotNull($dispute->resolved_at);
    }

    public function test_admin_can_dismiss_a_dispute(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = $this->makeSeller();
        $product = $this->makeProduct($seller);
        $order = $this->makeOrder($buyer, $seller, $product, 'cancelled');

        $dispute = OrderDispute::create([
            'order_id' => $order->id, 'raised_by' => $buyer->id,
            'reason' => 'Order should not have been cancelled.',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminDisputes::class)
            ->call('viewDispute', $dispute->id)
            ->call('startResolution', 'dismiss')
            ->set('resolutionNote', 'Cancellation was buyer-initiated; no action needed.')
            ->call('submitResolution');

        $this->assertSame('dismissed', $dispute->fresh()->status);
    }

    public function test_a_non_admin_cannot_access_the_disputes_page(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)
            ->get(route('admin.disputes'))
            ->assertForbidden();
    }
}
