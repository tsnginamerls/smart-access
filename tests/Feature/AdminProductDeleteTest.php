<?php

namespace Tests\Feature;

use App\Livewire\AdminProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProductDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(): Product
    {
        $sellerUser = User::factory()->create(['role' => 'seller', 'name' => 'Test Seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);

        return Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Test Product',
            'price' => 100,
            'stock' => 10,
            'active' => true,
        ]);
    }

    public function test_admin_can_delete_a_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();

        Livewire::actingAs($admin)
            ->test(AdminProducts::class)
            ->call('delete', $product->id);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_deleting_a_product_is_soft_not_permanent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();

        Livewire::actingAs($admin)->test(AdminProducts::class)->call('delete', $product->id);

        // Row still exists in the DB (soft delete), just excluded from normal queries.
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertNull(Product::find($product->id));
        $this->assertNotNull(Product::withTrashed()->find($product->id));
    }

    public function test_a_deleted_product_no_longer_appears_in_the_admin_products_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();

        Livewire::actingAs($admin)->test(AdminProducts::class)->call('delete', $product->id);

        $products = Livewire::actingAs($admin)->test(AdminProducts::class)->viewData('products');

        $this->assertFalse($products->contains('id', $product->id));
    }

    public function test_deleting_a_product_logs_an_audit_entry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->makeProduct();

        Livewire::actingAs($admin)->test(AdminProducts::class)->call('delete', $product->id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product.deleted',
            'user_id' => $admin->id,
            'subject_id' => $product->id,
        ]);
    }

    public function test_a_non_admin_cannot_reach_the_admin_products_route(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)->get('/admin/products')->assertForbidden();
    }
}
