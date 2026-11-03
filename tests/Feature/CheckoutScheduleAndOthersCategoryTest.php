<?php

namespace Tests\Feature;

use App\Livewire\BuyerCart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * IT-expert feedback: the pickup schedule is unavailable when Delivery is
 * chosen, and there's an "Others" product category.
 */
class CheckoutScheduleAndOthersCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    private function cartBuyer(): User
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Stall', 'municipality' => 'Cantilan']);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => Category::where('slug', 'others')->value('id'),
            'name_en' => 'Thing', 'price' => 50, 'stock' => 5, 'active' => true,
        ]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 1]);

        return $buyer;
    }

    public function test_the_migration_adds_others_to_an_existing_catalogue_only(): void
    {
        $migration = require database_path('migrations/2026_10_09_000100_add_others_category.php');

        // Existing catalogue without "Others" (the live site) → added once.
        Category::where('slug', 'others')->delete();
        $migration->up();
        $migration->up();
        $this->assertSame(1, Category::where('slug', 'others')->count());

        // Empty database (fresh install / restore target) → left untouched.
        DB::table('categories')->delete();
        $migration->up();
        $this->assertSame(0, Category::count());
    }

    public function test_the_others_category_exists_once_and_is_listed_last(): void
    {
        Category::create(['name_en' => 'Zucchini Crafts', 'slug' => 'zucchini', 'active' => true]);
        Category::create(['name_en' => 'Apples', 'slug' => 'apples', 'active' => true]);

        $this->assertSame(1, Category::where('slug', 'others')->count());
        $this->assertSame('Uban pa', Category::where('slug', 'others')->value('name_bisaya'));
        $this->assertSame('others', Category::ordered()->get()->last()->slug);
        $this->assertSame('apples', Category::ordered()->first()->slug);
    }

    public function test_the_pickup_schedule_is_hidden_for_delivery(): void
    {
        Livewire::actingAs($this->cartBuyer())->test(BuyerCart::class)
            ->call('proceedToCheckout')
            ->assertSee(__('buyer.schedule_pickup'))
            ->set('fulfillmentMethod', 'delivery')
            ->assertDontSee(__('buyer.schedule_pickup'));
    }

    public function test_a_delivery_order_never_saves_a_pickup_schedule(): void
    {
        Livewire::actingAs($this->cartBuyer())->test(BuyerCart::class)
            ->set('scheduledDate', now()->addDays(2)->toDateString())
            ->set('scheduledSlot', '09:00')
            ->set('fulfillmentMethod', 'delivery')
            ->set('deliveryMunicipality', 'Cantilan')->set('deliveryPurok', 'Purok 1')->set('deliveryBarangay', 'Magosilom (Pob.)')
            ->call('checkout');

        $order = Order::sole();
        $this->assertSame('delivery', $order->fulfillment_method);
        $this->assertNull($order->scheduled_pickup_at);
    }
}
