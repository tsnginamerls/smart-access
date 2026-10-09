<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Support\Locations;
use Database\Seeders\CategorySeeder;
use Database\Seeders\MunicipalSellersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MunicipalSellersSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(CategorySeeder::class);
    }

    public function test_five_verified_sellers_per_town_with_five_active_products_each(): void
    {
        $this->seed(MunicipalSellersSeeder::class);

        $sellers = Seller::with('user')->get();
        $this->assertCount(25, $sellers);

        foreach (Seller::MUNICIPALITIES as $town) {
            $this->assertCount(5, $sellers->where('municipality', $town), $town);
        }

        foreach ($sellers as $seller) {
            $this->assertTrue((bool) $seller->lgu_verified);
            $this->assertSame('verified', $seller->user->id_verification_status);
            $this->assertTrue(Locations::isBarangayOf($seller->barangay, $seller->municipality), $seller->business_name);
            $this->assertStringContainsString($seller->municipality, $seller->address);
            $this->assertSame(5, Product::where('seller_id', $seller->id)->where('active', true)->where('stock', '>', 0)->count());
        }

        // Only handicrafts (incl. woven and bamboo crafts) and delicacies, each with an authenticity seal.
        $this->assertSame(125, Product::whereHas('category', fn ($q) => $q->whereIn('slug', ['handicrafts', 'woven', 'bamboo', 'delicacies']))->count());
        $this->assertSame(125, Product::has('authenticitySeal')->count());
        $this->assertSame(10, Product::where('featured', true)->count(), 'two featured stalls per town');
        $this->assertSame(25, Seller::distinct()->count('latitude'), 'no two stalls share a map pin');
    }

    public function test_it_can_run_twice_without_duplicates_or_undoing_stock(): void
    {
        $this->seed(MunicipalSellersSeeder::class);
        $product = Product::first();
        $product->update(['stock' => 3]);

        $this->seed(MunicipalSellersSeeder::class);

        $this->assertSame(25, Seller::count());
        $this->assertSame(125, Product::count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_a_deleted_demo_seller_is_not_recreated_and_a_taken_phone_is_skipped(): void
    {
        $taken = User::factory()->create(['phone' => '09000001001']);
        $this->seed(MunicipalSellersSeeder::class);
        $this->assertSame(25, Seller::count(), 'the seeder moved past the taken number');

        $deleted = User::where('email', 'lola.ising@smartmarket.ph')->firstOrFail();
        $deleted->delete();
        $this->seed(MunicipalSellersSeeder::class);

        $this->assertNull(User::where('email', 'lola.ising@smartmarket.ph')->first());
        $this->assertSame('09000001001', $taken->fresh()->phone);
    }

    public function test_the_accounts_never_get_the_public_demo_password(): void
    {
        $this->seed(MunicipalSellersSeeder::class);

        foreach (User::where('role', 'seller')->get() as $user) {
            $this->assertFalse(Hash::check('password', $user->password), $user->email);
            $this->assertStringStartsWith('09000001', $user->phone);
        }
    }

    public function test_the_storefront_town_filter_shows_every_stall_in_the_town(): void
    {
        $this->seed(MunicipalSellersSeeder::class);

        $this->assertSame(25, Product::inMunicipality('Lanuza')->count());
        $this->get(route('catalog', ['municipality' => 'Lanuza']))->assertOk();
    }
}
