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

    public function test_two_verified_sellers_per_town_with_five_active_products_each(): void
    {
        $this->seed(MunicipalSellersSeeder::class);

        $sellers = Seller::with('user')->get();
        $this->assertCount(10, $sellers);

        foreach (Seller::MUNICIPALITIES as $town) {
            $this->assertCount(2, $sellers->where('municipality', $town), $town);
        }

        foreach ($sellers as $seller) {
            $this->assertTrue((bool) $seller->lgu_verified);
            $this->assertSame('verified', $seller->user->id_verification_status);
            $this->assertTrue(Locations::isBarangayOf($seller->barangay, $seller->municipality), $seller->business_name);
            $this->assertStringContainsString($seller->municipality, $seller->address);
            $this->assertSame(5, Product::where('seller_id', $seller->id)->where('active', true)->where('stock', '>', 0)->count());
        }

        // Every product is in a real category and has an authenticity seal.
        $this->assertSame(0, Product::whereNull('category_id')->count());
        $this->assertSame(50, Product::has('authenticitySeal')->count());
    }

    public function test_it_can_run_twice_without_duplicates_or_undoing_stock(): void
    {
        $this->seed(MunicipalSellersSeeder::class);
        $product = Product::first();
        $product->update(['stock' => 3]);

        $this->seed(MunicipalSellersSeeder::class);

        $this->assertSame(10, Seller::count());
        $this->assertSame(50, Product::count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_the_accounts_never_get_the_public_demo_password(): void
    {
        $this->seed(MunicipalSellersSeeder::class);

        foreach (User::where('role', 'seller')->get() as $user) {
            $this->assertFalse(Hash::check('password', $user->password), $user->email);
            $this->assertStringStartsWith('0900', $user->phone);
        }
    }

    public function test_the_storefront_town_filter_shows_both_stalls(): void
    {
        $this->seed(MunicipalSellersSeeder::class);

        $this->assertSame(10, Product::inMunicipality('Lanuza')->count());
        $this->get(route('catalog', ['municipality' => 'Lanuza']))->assertOk();
    }
}
