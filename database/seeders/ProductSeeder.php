<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\AuthenticitySeal;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $seller  = Seller::first();
        $buyer   = User::where('role', 'buyer')->first();

        if (! $seller) {
            return;
        }

        $categories = Category::pluck('id', 'slug');

        $products = [
            [
                'name_en'      => 'Bibingka Rice Cake',
                'name_fil'     => 'Bibingka',
                'name_bisaya'  => 'Bibingka',
                'description_en' => 'Traditional rice cake cooked in banana leaves, topped with salted egg and coconut strips. A staple delicacy from Carcanmadcarlan.',
                'story'        => 'Made from freshly pounded local glutinous rice, this recipe has been passed down for three generations in our family.',
                'price'        => 65.00,
                'stock'        => 80,
                'category_slug' => 'delicacies',
                'featured'     => true,
                'thumbnail'    => 'seed/bibingka.jpg',
            ],
            [
                'name_en'      => 'Palapa Woven Basket',
                'name_fil'     => 'Basket na Yantok',
                'name_bisaya'  => 'Basket nga Yantok',
                'description_en' => 'Hand-woven rattan basket, perfect for market use. Durable, eco-friendly, and made by skilled local artisans.',
                'story'        => 'Woven by women from Barangay Tigbao using rattan harvested sustainably from local forests.',
                'price'        => 280.00,
                'stock'        => 25,
                'category_slug' => 'handicrafts',
                'featured'     => true,
                'thumbnail'    => 'seed/basket.jpg',
            ],
            [
                'name_en'      => 'Kakanin Suman',
                'name_fil'     => 'Suman',
                'name_bisaya'  => 'Suman',
                'description_en' => 'Sticky rice wrapped in banana leaves, boiled to perfection. Sold per bundle of 5 pieces.',
                'story'        => 'Our suman uses organic malagkit rice grown in the upland farms of Carcanmadcarlan.',
                'price'        => 45.00,
                'stock'        => 120,
                'category_slug' => 'delicacies',
                'featured'     => false,
                'thumbnail'    => 'seed/suman.jpg',
            ],
            [
                'name_en'      => 'Wild Forest Honey',
                'name_fil'     => 'Pulot Gubat',
                'name_bisaya'  => 'Dugos sa Kagubatan',
                'description_en' => 'Pure wild honey harvested sustainably from the forests of Surigao del Sur. Unfiltered and chemical-free.',
                'story'        => 'Gathered by indigenous Manobo community members who have practiced sustainable honey harvesting for centuries.',
                'price'        => 350.00,
                'stock'        => 40,
                'category_slug' => 'honey',
                'featured'     => true,
                'thumbnail'    => 'seed/honey.jpg',
            ],
            [
                'name_en'      => 'Virgin Coconut Oil (250ml)',
                'name_fil'     => 'Langis ng Niyog',
                'name_bisaya'  => 'Lana sa Lubi',
                'description_en' => 'Cold-pressed virgin coconut oil from fresh, organic coconuts. Ideal for cooking and skin care.',
                'story'        => 'Extracted using traditional cold-press method to preserve nutrients. Made from coconuts harvested in Carcanmadcarlan\'s coastal barangays.',
                'price'        => 180.00,
                'stock'        => 60,
                'category_slug' => 'coconut',
                'featured'     => false,
                'thumbnail'    => 'seed/coconut-oil.jpg',
            ],
            [
                'name_en'      => 'Abaca Wall Decor',
                'name_fil'     => 'Dekorasyong Abaka',
                'name_bisaya'  => 'Dekorasyon sa Abaka',
                'description_en' => 'Hand-crafted abaca wall hanging, natural brown tones. Each piece is unique and made to order.',
                'story'        => 'Abaca fibers sourced from farms in the highlands. Woven by cooperative members from Brgy. Pagadian.',
                'price'        => 450.00,
                'stock'        => 15,
                'category_slug' => 'woven',
                'featured'     => true,
                'thumbnail'    => 'seed/abaca.jpg',
            ],
            [
                'name_en'      => 'Pickled Papaya (Atsara)',
                'name_fil'     => 'Atsarang Papaya',
                'name_bisaya'  => 'Atsara nga Papaya',
                'description_en' => 'Sweet and tangy pickled green papaya with carrots and peppers. In a 300g glass jar.',
                'story'        => 'Family recipe using locally grown papayas from our backyard garden, made fresh every week.',
                'price'        => 75.00,
                'stock'        => 90,
                'category_slug' => 'preserved',
                'featured'     => false,
                'thumbnail'    => 'seed/atsara.jpg',
            ],
            [
                'name_en'      => 'Bamboo Serving Tray',
                'name_fil'     => 'Trahe sa Kawayan',
                'name_bisaya'  => 'Suludlan sa Kawayan',
                'description_en' => 'Artisan bamboo serving tray, 30x20cm. Food-safe, heat-resistant, and hand-sanded smooth.',
                'story'        => 'Crafted by a father-son team from barangay Bugsukan using bamboo grown in their backyard.',
                'price'        => 320.00,
                'stock'        => 18,
                'category_slug' => 'bamboo',
                'featured'     => false,
                'thumbnail'    => 'seed/bamboo.webp',
            ],
            [
                'name_en'      => 'Organic Sweet Potato',
                'name_fil'     => 'Kamote',
                'name_bisaya'  => 'Kamote',
                'description_en' => 'Freshly harvested orange-flesh sweet potato. Sold per kilo. Organically grown without pesticides.',
                'story'        => 'Grown in the fertile volcanic soil of Carcanmadcarlan\'s upland farms. Harvested to order for maximum freshness.',
                'price'        => 35.00,
                'stock'        => 200,
                'category_slug' => 'produce',
                'featured'     => false,
                'thumbnail'    => 'seed/kamote.jpg',
            ],
            [
                'name_en'      => 'Coconut Vinegar (500ml)',
                'name_fil'     => 'Sukang Tuba',
                'name_bisaya'  => 'Suka nga Tuba',
                'description_en' => 'Naturally fermented coconut sap vinegar. Strong, aromatic, and great for adobo and dipping.',
                'story'        => 'Tapped by our community\'s mananguete (tuba tappers) and naturally fermented over 3 weeks without additives.',
                'price'        => 55.00,
                'stock'        => 75,
                'category_slug' => 'preserved',
                'featured'     => false,
                'thumbnail'    => 'seed/vinegar.jpg',
            ],
        ];

        foreach ($products as $i => $data) {
            $slug = $data['category_slug'];
            $catId = $categories[$slug] ?? $categories['delicacies'];

            $product = Product::firstOrCreate(
                ['name_en' => $data['name_en'], 'seller_id' => $seller->id],
                [
                    'seller_id'      => $seller->id,
                    'category_id'    => $catId,
                    'name_en'        => $data['name_en'],
                    'name_fil'       => $data['name_fil'],
                    'name_bisaya'    => $data['name_bisaya'],
                    'description_en' => $data['description_en'],
                    'story'          => $data['story'],
                    'price'          => $data['price'],
                    'stock'          => $data['stock'],
                    'min_order'      => 1,
                    'max_order'      => 20,
                    'active'         => true,
                    'featured'       => $data['featured'],
                    'seasonal'       => false,
                    'thumbnail'      => $data['thumbnail'],
                ]
            );

            // Backfill thumbnail on existing records that don't have one
            if (! $product->thumbnail) {
                $product->update(['thumbnail' => $data['thumbnail']]);
            }

            // Ensure product_images record 0 points to the seed image.
            // updateOrCreate repairs stale paths left by previous deploys.
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 0],
                ['path' => $data['thumbnail']]
            );

            // Generate authenticity seal + QR for each product.
            // Always regenerate the SVG file — Render's ephemeral storage loses generated
            // files on redeploy even when the DB record already exists.
            $seal = $product->authenticitySeal;
            if (! $seal) {
                $qrCode = Str::uuid()->toString();
                $seal = AuthenticitySeal::create([
                    'product_id' => $product->id,
                    'qr_code'    => $qrCode,
                ]);
            }
            Storage::disk('public')->put(
                "qrcodes/{$seal->qr_code}.svg",
                QrCode::format('svg')->size(300)->generate(url("/verify/{$seal->qr_code}"))
            );

            // Seed a couple of reviews per featured product. reviews.order_id is
            // required (one review per completed purchase), so each seeded review
            // gets a matching completed order for the demo buyer.
            if ($data['featured'] && $buyer) {
                $hasReview = Review::where('product_id', $product->id)
                    ->where('user_id', $buyer->id)
                    ->exists();

                if (! $hasReview) {
                    $order = Order::create([
                        'buyer_id'       => $buyer->id,
                        'status'         => 'completed',
                        'payment_method' => 'cod',
                        'payment_status' => 'paid',
                        'subtotal'       => $product->price,
                        'total'          => $product->price,
                        'confirmed_at'   => now(),
                        'completed_at'   => now(),
                    ]);

                    OrderItem::create([
                        'order_id'      => $order->id,
                        'product_id'    => $product->id,
                        'seller_id'     => $seller->id,
                        'qty'           => 1,
                        'unit_price'    => $product->price,
                        'subtotal'      => $product->price,
                        'seller_status' => 'ready',
                    ]);

                    Review::create([
                        'product_id' => $product->id,
                        'user_id'    => $buyer->id,
                        'order_id'   => $order->id,
                        'rating'     => rand(4, 5),
                        'body'       => 'Great quality product! Fast delivery and well-packaged.',
                        'approved'   => true,
                    ]);
                }
            }
        }
    }
}
