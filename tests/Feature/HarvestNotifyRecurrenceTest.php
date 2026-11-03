<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HarvestAlert;
use App\Models\HarvestCalendar;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regression for a bug found in a whole-app audit (2026-09): harvest:notify
 * only ever queried whereNull('notified_at'), so once a subscription's alert
 * fired once, it was permanently excluded — the buyer would never hear about
 * that product coming back into season again next year.
 */
class HarvestNotifyRecurrenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_subscription_notified_last_year_fires_again_this_year(): void
    {
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]);

        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Mango Farm']);
        $category = Category::create(['name_en' => 'Fruits', 'slug' => 'fruits-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Mangoes',
            'price' => 100,
            'stock' => 10,
            'active' => true,
        ]);

        $currentMonth = now()->month;
        HarvestCalendar::create(['product_id' => $product->id, 'month' => $currentMonth, 'availability' => 'in_season']);

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $alert = HarvestAlert::create([
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'notified_at' => now()->subYear(),
        ]);

        $this->artisan('harvest:notify')->assertSuccessful();

        $this->assertTrue($alert->fresh()->notified_at->isToday());
    }

    public function test_a_subscription_already_notified_this_month_does_not_fire_again(): void
    {
        config(['services.semaphore.key' => 'test-key']);
        Http::fake(['api.semaphore.co/*' => Http::response(['status' => 'success'], 200)]);

        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Mango Farm']);
        $category = Category::create(['name_en' => 'Fruits', 'slug' => 'fruits-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Mangoes',
            'price' => 100,
            'stock' => 10,
            'active' => true,
        ]);

        $currentMonth = now()->month;
        HarvestCalendar::create(['product_id' => $product->id, 'month' => $currentMonth, 'availability' => 'in_season']);

        $buyer = User::factory()->create(['role' => 'buyer', 'phone' => '09171234567']);
        $notifiedAt = now()->startOfMonth()->addDay();
        $alert = HarvestAlert::create([
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'notified_at' => $notifiedAt,
        ]);

        $this->artisan('harvest:notify')->assertSuccessful();

        $this->assertTrue($alert->fresh()->notified_at->equalTo($notifiedAt));
        Http::assertNothingSent();
    }
}
