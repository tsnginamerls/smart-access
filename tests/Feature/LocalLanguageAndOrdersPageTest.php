<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocalLanguageAndOrdersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_names_use_clear_local_words_and_never_the_curse_word(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertSame('Gipreserba nga Pagkaon', Category::where('slug', 'preserved')->value('name_bisaya'));
        $this->assertSame(0, Category::where('name_bisaya', 'Giatay')->count());
    }

    public function test_the_migration_renames_only_untouched_seeded_names(): void
    {
        DB::table('categories')->insert([
            ['name_en' => 'Preserved Foods', 'name_bisaya' => 'Giatay', 'slug' => 'preserved', 'active' => true],
            ['name_en' => 'Handicrafts', 'name_bisaya' => 'Admin Renamed', 'slug' => 'handicrafts', 'active' => true],
        ]);

        (require database_path('migrations/2026_10_11_000000_local_category_names.php'))->up();

        $this->assertSame('Gipreserba nga Pagkaon', Category::where('slug', 'preserved')->value('name_bisaya'));
        $this->assertSame('Admin Renamed', Category::where('slug', 'handicrafts')->value('name_bisaya'));
    }

    public function test_orders_page_cards_show_the_stall_product_and_total(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'locale' => 'en']);
        $seller = Seller::create(['user_id' => User::factory()->create(['role' => 'seller'])->id, 'business_name' => 'Lola Ising\'s Kakanin']);
        $category = Category::create(['name_en' => 'Food', 'slug' => 'food', 'active' => true]);
        $p1 = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Rice Cake', 'name_bisaya' => 'Bibingka', 'price' => 45, 'stock' => 9, 'active' => true]);
        $p2 = Product::create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Suman', 'price' => 50, 'stock' => 9, 'active' => true]);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'pending', 'payment_status' => 'unpaid', 'subtotal' => 140, 'total' => 140]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p1->id, 'seller_id' => $seller->id, 'qty' => 2, 'unit_price' => 45, 'subtotal' => 90]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p2->id, 'seller_id' => $seller->id, 'qty' => 1, 'unit_price' => 50, 'subtotal' => 50]);
        app()->setLocale('en');

        $this->actingAs($buyer)->get(route('buyer.orders'))->assertOk()
            ->assertSeeInOrder(['Lola Ising', 'Bibingka', '× 2', '+1 more item', 'Total (3 items):', '₱140.00'], false)
            ->assertDontSee('M10.325 4.317', false); // no settings gear

        $this->actingAs($buyer)->get(route('buyer.order-detail', $order))->assertOk()
            ->assertSee(__('buyer.payment_status_unpaid'))->assertDontSee('buyer.payment_status_unpaid');
    }
}
