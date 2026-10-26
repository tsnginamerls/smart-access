<?php

namespace Tests\Feature\Concerns;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;

/** Small builders shared by the panel-revision tests. */
trait MarketplaceFixtures
{
    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function buyer(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => 'buyer', 'phone' => '0917' . random_int(1000000, 9999999)], $attributes));
    }

    protected function seller(array $sellerAttributes = [], array $userAttributes = []): Seller
    {
        $user = User::factory()->create(array_merge(['role' => 'seller', 'phone' => '0918' . random_int(1000000, 9999999)], $userAttributes));
        $seller = Seller::create(array_merge(['user_id' => $user->id, 'business_name' => 'Stall ' . $user->id, 'municipality' => 'Cantilan'], $sellerAttributes));
        $seller->forceFill(['lgu_verified' => true, 'verified_at' => now()])->save();

        return $seller->fresh('user');
    }

    protected function product(Seller $seller, array $attributes = []): Product
    {
        $category = Category::first() ?? Category::create(['name_en' => 'Food', 'slug' => 'food-' . uniqid(), 'active' => true, 'icon' => '🍯']);

        return Product::create(array_merge([
            'seller_id' => $seller->id, 'category_id' => $category->id, 'name_en' => 'Bibingka',
            'description_en' => 'Rice cake baked in banana leaves.', 'price' => 100, 'stock' => 10,
            'active' => true, 'thumbnail' => 'products/x.jpg',
        ], $attributes));
    }

    /** A completed order of $qty × $product by $buyer, completed at $completedAt. */
    protected function completedOrder(Product $product, User $buyer, int $qty = 1, $completedAt = null, string $status = 'completed'): Order
    {
        $order = Order::create([
            'buyer_id' => $buyer->id, 'status' => $status, 'payment_method' => 'cod', 'fulfillment_method' => 'pickup',
            'subtotal' => $product->price * $qty, 'total' => $product->price * $qty,
            'completed_at' => $status === 'completed' ? ($completedAt ?? now()) : null,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $product->seller_id,
            'qty' => $qty, 'unit_price' => $product->price, 'subtotal' => $product->price * $qty,
            'seller_status' => $status === 'pending' ? 'pending' : 'ready',
        ]);

        return $order;
    }

    /** A review of $product with $rating, from a fresh buyer's completed order. */
    protected function review(Product $product, int $rating, ?string $body = null, $at = null): Review
    {
        $buyer = $this->buyer();
        $order = $this->completedOrder($product, $buyer);
        $review = new Review(['product_id' => $product->id, 'user_id' => $buyer->id, 'order_id' => $order->id, 'rating' => $rating, 'body' => $body, 'approved' => true]);
        if ($at) {
            $review->created_at = $at;
            $review->updated_at = $at;
        }
        $review->save();

        return $review;
    }
}
