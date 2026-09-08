<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupOrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_paying_a_grouped_order_marks_every_order_in_the_group_paid(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        // Two linked sub-orders, as checkout() would create for a 2-seller cart
        $root = Order::create(['buyer_id' => $buyer->id, 'payment_method' => 'gcash', 'subtotal' => 100, 'total' => 100]);
        $child = Order::create(['buyer_id' => $buyer->id, 'payment_method' => 'gcash', 'subtotal' => 250, 'total' => 250]);
        Order::whereIn('id', [$root->id, $child->id])->update(['is_group_order' => true, 'group_order_id' => $root->id]);

        // PAYMONGO_SECRET_KEY is empty in the test env, so pay() takes the
        // demo-mode fallback path — exactly what should mark BOTH orders paid.
        $this->actingAs($buyer)->get(route('buyer.pay', $root))
            ->assertRedirect(route('buyer.order-detail', $root));

        $this->assertEquals('paid', $root->fresh()->payment_status);
        $this->assertEquals('paid', $child->fresh()->payment_status, 'sibling order in the group must also be marked paid');
    }
}
