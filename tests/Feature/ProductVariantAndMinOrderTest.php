<?php

namespace Tests\Feature;

use App\Livewire\ProductDetail;
use App\Livewire\SellerProductForm;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression coverage for two bugs found in a whole-app audit (2026-09):
 *
 * 1. Variant products saved product.price as a hardcoded 0 and never synced
 *    it afterward (unlike stock, which was kept in sync) — so the catalog
 *    card, price filter/sort, and any total that reads product.price
 *    directly all silently saw ₱0.00 for a variant product.
 * 2. A product's min_order was collected and displayed but never actually
 *    enforced when adding to cart or buying now.
 */
class ProductVariantAndMinOrderTest extends TestCase
{
    use RefreshDatabase;

    private function makeSeller(): array
    {
        // Listing rules (ListingReview) need a photo; keep uploads off the real disk.
        Storage::fake(config('filesystems.public_disk'));
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['lgu_verified' => true, 'user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        return [$sellerUser, $seller];
    }

    private function makeCategory(): Category
    {
        return Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
    }

    public function test_saving_a_variant_product_syncs_price_to_the_lowest_active_variant_price(): void
    {
        [$sellerUser] = $this->makeSeller();
        $category = $this->makeCategory();

        Livewire::actingAs($sellerUser)
            ->test(SellerProductForm::class)
            ->set('name_en', 'Rice')
            ->set('category_id', $category->id)
            ->set('description_en', 'Made by hand in Cantilan and sold fresh every week.')
            ->set('images', [UploadedFile::fake()->image('photo.jpg')])
            ->set('hasVariants', true)
            ->set('variants', [
                ['id' => null, 'label' => '5kg', 'price' => '250', 'stock' => '10', 'active' => true],
                ['id' => null, 'label' => '10kg', 'price' => '480', 'stock' => '5', 'active' => true],
            ])
            ->call('save');

        $product = Product::where('name_en', 'Rice')->firstOrFail();

        $this->assertSame('250.00', number_format($product->price, 2, '.', ''));
        $this->assertSame(15, $product->stock);
    }

    public function test_variant_price_sync_ignores_inactive_variants(): void
    {
        [$sellerUser] = $this->makeSeller();
        $category = $this->makeCategory();

        Livewire::actingAs($sellerUser)
            ->test(SellerProductForm::class)
            ->set('name_en', 'Mangoes')
            ->set('category_id', $category->id)
            ->set('description_en', 'Made by hand in Cantilan and sold fresh every week.')
            ->set('images', [UploadedFile::fake()->image('photo.jpg')])
            ->set('hasVariants', true)
            ->set('variants', [
                ['id' => null, 'label' => 'Small (cheap, discontinued)', 'price' => '50', 'stock' => '0', 'active' => false],
                ['id' => null, 'label' => 'Large', 'price' => '300', 'stock' => '8', 'active' => true],
            ])
            ->call('save');

        $product = Product::where('name_en', 'Mangoes')->firstOrFail();

        $this->assertSame('300.00', number_format($product->price, 2, '.', ''));
    }

    public function test_a_seller_can_optionally_set_color_and_size_on_a_product(): void
    {
        [$sellerUser] = $this->makeSeller();
        $category = $this->makeCategory();

        Livewire::actingAs($sellerUser)
            ->test(SellerProductForm::class)
            ->set('name_en', 'Woven Basket')
            ->set('category_id', $category->id)
            ->set('description_en', 'Made by hand in Cantilan and sold fresh every week.')
            ->set('images', [UploadedFile::fake()->image('photo.jpg')])
            ->set('price', '250')
            ->set('stock', '10')
            ->set('color', 'Natural')
            ->set('size', 'Medium')
            ->call('save');

        $product = Product::where('name_en', 'Woven Basket')->firstOrFail();

        $this->assertSame('Natural', $product->color);
        $this->assertSame('Medium', $product->size);
    }

    public function test_a_5_mb_product_photo_is_accepted(): void
    {
        Storage::fake(config('filesystems.public_disk'));
        [$sellerUser] = $this->makeSeller();
        $category = $this->makeCategory();

        Livewire::actingAs($sellerUser)
            ->test(SellerProductForm::class)
            ->set('name_en', 'Big Photo Rice')
            ->set('category_id', $category->id)
            ->set('description_en', 'Made by hand in Cantilan and sold fresh every week.')
            ->set('price', '100')
            ->set('stock', '5')
            ->set('images', [UploadedFile::fake()->image('rice.jpg')->size(5120)])
            ->call('save')
            ->assertHasNoErrors('images.0');

        $this->assertDatabaseHas('products', ['name_en' => 'Big Photo Rice']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('locales')]
    public function test_a_photo_over_5_mb_is_rejected_with_a_clear_message(string $locale): void
    {
        Storage::fake(config('filesystems.public_disk'));
        app()->setLocale($locale);
        [$sellerUser] = $this->makeSeller();
        $category = $this->makeCategory();

        Livewire::actingAs($sellerUser)
            ->test(SellerProductForm::class)
            ->set('name_en', 'Too Big Photo')
            ->set('category_id', $category->id)
            ->set('description_en', 'Made by hand in Cantilan and sold fresh every week.')
            ->set('price', '100')
            ->set('stock', '5')
            ->set('images', [UploadedFile::fake()->image('rice.jpg')->size(5121)])
            ->call('save')
            ->assertHasErrors(['images.0' => 'max'])
            ->assertSee(__('seller.photo_too_large', ['max' => '5 MB'], $locale));

        $this->assertDatabaseMissing('products', ['name_en' => 'Too Big Photo']);
    }

    public static function locales(): array
    {
        return ['english' => ['en'], 'bisaya' => ['bsy']];
    }

    public function test_color_and_size_are_optional_and_default_to_null(): void
    {
        [$sellerUser] = $this->makeSeller();
        $category = $this->makeCategory();

        Livewire::actingAs($sellerUser)
            ->test(SellerProductForm::class)
            ->set('name_en', 'Dried Fish')
            ->set('category_id', $category->id)
            ->set('description_en', 'Made by hand in Cantilan and sold fresh every week.')
            ->set('images', [UploadedFile::fake()->image('photo.jpg')])
            ->set('price', '80')
            ->set('stock', '20')
            ->call('save');

        $product = Product::where('name_en', 'Dried Fish')->firstOrFail();

        $this->assertNull($product->color);
        $this->assertNull($product->size);
    }

    public function test_a_buyer_cannot_add_to_cart_below_the_products_minimum_order(): void
    {
        [, $seller] = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Sacks of Corn',
            'price' => 500,
            'stock' => 50,
            'min_order' => 5,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);

        Livewire::actingAs($buyer)
            ->test(ProductDetail::class, ['product' => $product])
            ->assertSet('qty', 5) // starts at min_order, not 1
            ->call('decrementQty')
            ->call('decrementQty')
            ->assertSet('qty', 5) // decrementQty already refuses to go below min_order
            ->call('addToCart');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'qty' => 5,
        ]);
    }

    public function test_the_cart_quantity_stepper_cannot_go_below_min_order(): void
    {
        [, $seller] = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Sacks of Corn',
            'price' => 500,
            'stock' => 50,
            'min_order' => 5,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);
        $item = CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'qty' => 5]);

        Livewire::actingAs($buyer)
            ->test(\App\Livewire\BuyerCart::class)
            ->call('updateQty', $item->id, 2);

        $this->assertSame(5, $item->fresh()->qty);
    }

    public function test_api_cart_and_order_use_the_selected_variants_price_and_stock_not_the_products(): void
    {
        [, $seller] = $this->makeSeller();
        $category = $this->makeCategory();
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name_en' => 'Rice',
            'price' => 0,
            'stock' => 0,
            'active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'label' => '5kg',
            'price' => 250,
            'stock' => 10,
            'active' => true,
        ]);

        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer, 'sanctum')
            ->postJson('/api/cart', ['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 2])
            ->assertCreated();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'qty' => 2,
        ]);

        $this->actingAs($buyer, 'sanctum')
            ->postJson('/api/orders', ['payment_method' => 'cod'])
            ->assertCreated()
            ->assertJsonPath('items.0.unit_price', '250.00')
            ->assertJsonPath('items.0.subtotal', '500.00');

        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertSame(0, $product->fresh()->stock);
    }
}
