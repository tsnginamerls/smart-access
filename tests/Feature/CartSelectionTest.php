<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\Barangay;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeSellerProduct(string $name, int $stock = 10, float $price = 100): Product
    {
        $barangay = Barangay::create(['name' => 'Test Barangay ' . uniqid(), 'municipality' => 'Test', 'province' => 'Surigao del Sur']);
        $sellerUser = User::factory()->create(['role' => 'seller', 'barangay_id' => $barangay->id]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => $name]);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'cat-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id, 'barangay_id' => $barangay->id,
            'name_en' => $name . ' Product', 'price' => $price, 'stock' => $stock, 'active' => true,
        ]);
    }

    public function test_mount_defaults_to_all_items_selected(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $p1 = $this->makeSellerProduct('Seller A');
        $p2 = $this->makeSellerProduct('Seller B');
        $i1 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id, 'qty' => 1]);
        $i2 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p2->id, 'qty' => 1]);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->assertSet('selectedItemIds', fn ($ids) => count($ids) === 2 && in_array($i1->id, $ids) && in_array($i2->id, $ids));
    }

    public function test_unchecking_one_item_excludes_it_from_total(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $p1 = $this->makeSellerProduct('Seller A', price: 100);
        $p2 = $this->makeSellerProduct('Seller B', price: 250);
        $i1 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id, 'qty' => 1]);
        $i2 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p2->id, 'qty' => 1]);

        $component = Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('selectedItemIds', [$i1->id]); // uncheck item 2

        $html = $component->html();
        // Total shown in the sticky bar should reflect only item 1's price (100), not 350
        $this->assertStringContainsString('100.00', $html);
        $this->assertStringNotContainsString('350.00', $html);
    }

    public function test_toggle_seller_selects_and_deselects_its_whole_group(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $p1 = $this->makeSellerProduct('Seller A');
        $i1 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id, 'qty' => 1]);

        $component = Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('selectedItemIds', []) // start with nothing selected
            ->call('toggleSeller', [$i1->id])
            ->assertSet('selectedItemIds', [$i1->id])
            ->call('toggleSeller', [$i1->id])
            ->assertSet('selectedItemIds', []);
    }

    public function test_checkout_with_items_from_two_sellers_creates_two_linked_orders(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $p1 = $this->makeSellerProduct('Seller A', price: 100);
        $p2 = $this->makeSellerProduct('Seller B', price: 250);
        $i1 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id, 'qty' => 1]);
        $i2 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p2->id, 'qty' => 1]);
        $point = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('pickupPointId', $point->id)
            ->set('paymentMethod', 'cod')
            ->call('checkout')
            ->assertSet('message', '');

        $this->assertDatabaseCount('orders', 2);

        $orders = Order::orderBy('id')->get();
        $this->assertTrue($orders[0]->is_group_order);
        $this->assertTrue($orders[1]->is_group_order);
        $this->assertEquals($orders[0]->id, $orders[0]->group_order_id, 'root order should point to itself');
        $this->assertEquals($orders[0]->id, $orders[1]->group_order_id, 'child order should point to root');
        $this->assertEquals(100.0, (float) $orders[0]->total);
        $this->assertEquals(250.0, (float) $orders[1]->total);
        // Both cart items stay put — checking out doesn't clear the cart.
        $this->assertDatabaseCount('cart_items', 2);

        echo "\nPASS: 2 sub-orders created ({$orders[0]->order_number}, {$orders[1]->order_number}), linked via group_order_id={$orders[0]->group_order_id}, cart items retained\n";
    }

    public function test_checkout_only_orders_selected_items_but_keeps_everything_in_the_cart(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $p1 = $this->makeSellerProduct('Seller A', price: 100);
        $p2 = $this->makeSellerProduct('Seller B', price: 250);
        $i1 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id, 'qty' => 1]);
        $i2 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p2->id, 'qty' => 1]);
        $point = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);

        Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('selectedItemIds', [$i1->id]) // only check out item 1
            ->set('pickupPointId', $point->id)
            ->set('paymentMethod', 'cod')
            ->call('checkout')
            ->assertSet('message', '');

        // Only the selected item was ordered...
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $p1->id]);
        $this->assertDatabaseMissing('order_items', ['product_id' => $p2->id]);

        // ...but BOTH cart items remain, including the one that was just ordered.
        $this->assertDatabaseCount('cart_items', 2);
        $this->assertDatabaseHas('cart_items', ['id' => $i1->id]);
        $this->assertDatabaseHas('cart_items', ['id' => $i2->id]);
    }

    public function test_reordering_the_same_item_creates_a_second_independent_order(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $p1 = $this->makeSellerProduct('Seller A', stock: 10, price: 100);
        $i1 = CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id, 'qty' => 1]);
        $point = PickupPoint::create(['name' => 'Test Point', 'address' => 'Somewhere', 'active' => true]);

        $component = Livewire::actingAs($buyer)->test(BuyerCart::class)
            ->set('pickupPointId', $point->id)
            ->set('paymentMethod', 'cod');

        $component->call('checkout')->assertSet('message', '');
        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals(9, $p1->fresh()->stock);

        // The cart item is still there (and still selected) — order it again.
        $component->call('checkout')->assertSet('message', '');

        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertEquals(8, $p1->fresh()->stock, 'stock should decrement again for the second order');
    }
}
