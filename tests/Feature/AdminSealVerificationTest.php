<?php

namespace Tests\Feature;

use App\Livewire\AdminProducts;
use App\Models\AuthenticitySeal;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Admin → Products verifies the Authenticity Seal that a buyer sees when
 * scanning a product's QR code — the website used to have no way to do it,
 * so every scan said "Verification Pending".
 */
class AdminSealVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function product(bool $lguVerified = true, bool $active = true, bool $withSeal = true): Product
    {
        $seller = Seller::create([
            'user_id' => User::factory()->create(['role' => 'seller', 'name' => 'Maria Santos'])->id,
            'business_name' => "Maria's Delicacies", 'lgu_verified' => $lguVerified,
        ]);
        $category = Category::create(['name_en' => 'Cat', 'slug' => 'cat-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Wild Forest Honey',
            'name_bisaya' => 'Dugos sa Kagubatan', 'price' => 350, 'stock' => 5, 'active' => $active,
        ]);
        if ($withSeal) {
            AuthenticitySeal::create(['product_id' => $product->id, 'qr_code' => (string) str()->uuid()]);
        }

        return $product->fresh('authenticitySeal');
    }

    public function test_verifying_a_seal_makes_the_qr_scan_show_authenticity_verified_and_revoking_undoes_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'LGU Admin']);
        $product = $this->product();
        $scan = route('products.verify-qr', $product->authenticitySeal->qr_code);

        $this->get($scan)->assertOk()->assertSee('Verification Pending');

        Livewire::actingAs($admin)->test(AdminProducts::class)->call('toggleSeal', $product->id);

        $seal = $product->authenticitySeal->fresh();
        $this->assertTrue($seal->isVerified());
        $this->assertSame($admin->id, $seal->verified_by);
        $this->get($scan)->assertOk()->assertSee('Authenticity Verified')->assertSee('LGU Admin');
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.seal_verified']);

        Livewire::actingAs($admin)->test(AdminProducts::class)->call('toggleSeal', $product->id);

        $this->assertFalse($seal->fresh()->isVerified());
        $this->get($scan)->assertSee('Verification Pending');
    }

    public function test_a_product_without_a_seal_gets_one_when_verified(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->product(withSeal: false);

        Livewire::actingAs($admin)->test(AdminProducts::class)->call('toggleSeal', $product->id);

        $seal = $product->fresh()->authenticitySeal;
        $this->assertNotNull($seal);
        $this->assertTrue($seal->isVerified());
        Storage::disk('public')->assertExists("qrcodes/{$seal->qr_code}.svg");
    }

    public function test_bulk_verify_only_covers_active_products_of_lgu_verified_sellers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ok = $this->product();
        $unverifiedSeller = $this->product(lguVerified: false);
        $inactive = $this->product(active: false);

        Livewire::actingAs($admin)->test(AdminProducts::class)
            ->assertSee('Verify all from LGU-verified sellers (1)')
            ->call('verifyAllFromVerifiedSellers')
            ->assertDontSee('Verify all from LGU-verified sellers');

        $this->assertTrue($ok->authenticitySeal->fresh()->isVerified());
        $this->assertFalse($unverifiedSeller->authenticitySeal->fresh()->isVerified());
        $this->assertFalse($inactive->authenticitySeal->fresh()->isVerified());
    }

    public function test_the_seal_filter_lists_pending_and_verified_products(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = $this->product();
        $verified = $this->product();
        $verified->authenticitySeal->update(['verified_by' => $admin->id, 'verified_at' => now()]);
        $verified->update(['name_en' => 'Bamboo Tray']);

        Livewire::actingAs($admin)->test(AdminProducts::class)
            ->set('sealFilter', 'pending')->assertSee('Wild Forest Honey')->assertDontSee('Bamboo Tray')
            ->set('sealFilter', 'verified')->assertSee('Bamboo Tray')->assertDontSee('Wild Forest Honey');
    }
}
