<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Livewire\ProductDetail;
use App\Livewire\ProductGrid;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Only buyer accounts shop (User::canShop()). An admin or seller who wants to
 * buy uses a separate buyer account — one account per role.
 */
class BuyerOnlyShoppingTest extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $seller = Seller::create([
            'user_id' => User::factory()->create(['role' => 'seller'])->id,
            'business_name' => 'Shop ' . uniqid(),
        ]);
        $seller->forceFill(['lgu_verified' => true])->save();
        $category = Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Honey', 'price' => 100, 'stock' => 10, 'active' => true,
        ]);
    }

    public static function nonBuyerRoles(): array
    {
        return ['admin' => ['admin'], 'seller' => ['seller']];
    }

    #[DataProvider('nonBuyerRoles')]
    public function test_a_non_buyer_cannot_quick_add_from_the_grid(string $role): void
    {
        $product = $this->product();
        $user = User::factory()->create(['role' => $role]);

        Livewire::actingAs($user)->test(ProductGrid::class)->call('quickAdd', $product->id);

        $this->assertDatabaseCount('cart_items', 0);
    }

    #[DataProvider('nonBuyerRoles')]
    public function test_a_non_buyer_cannot_add_to_cart_or_buy_now_from_the_product_page(string $role): void
    {
        $product = $this->product();
        $user = User::factory()->create(['role' => $role]);

        Livewire::actingAs($user)->test(ProductDetail::class, ['product' => $product])
            ->call('addToCart')
            ->call('buyNow')
            ->assertNoRedirect();

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    #[DataProvider('nonBuyerRoles')]
    public function test_the_product_page_shows_a_notice_instead_of_buy_buttons(string $role): void
    {
        $product = $this->product();
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->withSession(['locale' => 'en'])->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Only buyer accounts can add to cart or buy')
            ->assertDontSee('wire:click="buyNow"', false)
            ->assertDontSee('wire:click="addToCart"', false);
    }

    #[DataProvider('nonBuyerRoles')]
    public function test_a_non_buyer_cannot_check_out_even_with_cart_rows(string $role): void
    {
        $product = $this->product();
        $user = User::factory()->create(['role' => $role]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'qty' => 1]);
        $point = PickupPoint::create(['name' => 'Point', 'address' => 'Somewhere', 'active' => true]);

        Livewire::actingAs($user)->test(BuyerCart::class)
            ->set('pickupPointId', $point->id)
            ->set('paymentMethod', 'cod')
            ->call('checkout');

        $this->assertDatabaseCount('orders', 0);
    }

    #[DataProvider('nonBuyerRoles')]
    public function test_a_non_buyer_is_refused_by_the_cart_api(string $role): void
    {
        $product = $this->product();
        Sanctum::actingAs(User::factory()->create(['role' => $role]));

        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertForbidden();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_a_buyer_can_still_add_to_cart(): void
    {
        $product = $this->product();
        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)->test(ProductGrid::class)->call('quickAdd', $product->id);

        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'product_id' => $product->id]);
    }
}
