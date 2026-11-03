<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\OrderNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

/** Checkout never ends on a 500 page: failures are logged and explained, notifications can't break a placed order. */
class CheckoutResilienceTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create(['role' => 'buyer']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall']);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food', 'active' => true]);
        $product = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Suman', 'price' => 50, 'stock' => 5, 'active' => true]);
        CartItem::create(['user_id' => $this->buyer->id, 'product_id' => $product->id, 'qty' => 1]);
    }

    public function test_an_unexpected_error_shows_a_message_and_keeps_the_cart(): void
    {
        Order::creating(fn () => throw new \LogicException('database exploded'));

        Livewire::actingAs($this->buyer)->test(BuyerCart::class)
            ->call('checkout')
            ->assertSet('message', __('buyer.checkout_failed'))
            ->assertNoRedirect();

        $this->assertSame(0, Order::count());
        $this->assertSame(1, CartItem::count());
    }

    public function test_a_notification_failure_does_not_break_a_placed_order(): void
    {
        $notifier = Mockery::mock(OrderNotifier::class);
        $notifier->shouldReceive('orderPlaced')->andThrow(new \RuntimeException('mail server down'));
        $this->app->instance(OrderNotifier::class, $notifier);

        Livewire::actingAs($this->buyer)->test(BuyerCart::class)
            ->call('checkout')
            ->assertRedirect(route('buyer.order-detail', Order::sole()));

        $this->assertSame(0, CartItem::count());
    }

    public function test_the_container_keeps_php_errors_and_writes_the_admin_log(): void
    {
        $this->assertStringContainsString('catch_workers_output = yes', file_get_contents(base_path('docker/php-fpm-logging.conf')));
        $this->assertStringContainsString('zz-logging.conf', file_get_contents(base_path('Dockerfile')));
        $start = file_get_contents(base_path('docker/start.sh'));
        $this->assertStringContainsString('LOG_STACK=single,stderr', $start);
        $this->assertStringContainsString('chown -R www-data:www-data storage/logs', $start);
    }
}
