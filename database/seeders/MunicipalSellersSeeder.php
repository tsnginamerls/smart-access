<?php

namespace Database\Seeders;

use App\Models\AuthenticitySeal;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Seller;
use App\Models\User;
use App\Support\Locations;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Demo storefront content: two verified sellers in each service town
 * (Carrascal, Cantilan, Madrid, Carmen, Lanuza), five products each.
 *
 * Safe to run more than once (accounts by email, products by name + seller)
 * and safe on production: the accounts do NOT get the well-known `password`.
 * They share DEMO_SELLER_PASSWORD when that is set, otherwise one random
 * password, printed once when the accounts are first created. Phone numbers
 * use the unassigned 0900 prefix (like the seeded admin) so no order SMS
 * reaches a real person.
 *
 *   php artisan db:seed --class=MunicipalSellersSeeder --force
 */
class MunicipalSellersSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');
        if ($categories->isEmpty()) {
            $this->call(CategorySeeder::class);
            $categories = Category::pluck('id', 'slug');
        }

        $admin = User::where('role', 'admin')->orderBy('id')->first();
        // Random but easy to type on a phone, e.g. Demo-k3Xa9p-42.
        $password = env('DEMO_SELLER_PASSWORD') ?: 'Demo-' . Str::random(6) . '-' . random_int(10, 99);
        $hash = Hash::make($password);
        $created = 0;

        foreach (self::SELLERS as $i => $data) {
            $user = User::where('email', $data['email'])->first();

            if (! $user) {
                $user = new User();
                $user->forceFill([
                    'name' => $data['owner'],
                    'email' => $data['email'],
                    'phone' => sprintf('090000001%02d', $i + 1),
                    'password' => $hash,
                    'role' => 'seller',
                    'purok' => $data['purok'],
                    'barangay' => $data['barangay'],
                    'municipality' => $data['municipality'],
                    'id_verification_status' => 'verified',
                    'id_verified_at' => now(),
                    'id_verified_by' => $admin?->id,
                ])->save();
                $created++;
            }

            [$lat, $lng] = Locations::center($data['municipality']);

            $seller = Seller::firstOrNew(['user_id' => $user->id]);
            $seller->forceFill([
                'business_name' => $data['business'],
                'bio' => $data['bio'],
                'lgu_verified' => true,
                'verified_by' => $seller->verified_by ?? $admin?->id,
                'verified_at' => $seller->verified_at ?? now(),
                'capacity_status' => 'available',
                'purok' => $data['purok'],
                'barangay' => $data['barangay'],
                'municipality' => $data['municipality'],
                // A little apart from the town centre so the two stalls in a
                // town don't sit on the same map pin.
                'latitude' => $lat + ($i % 2 ? 0.004 : -0.004),
                'longitude' => $lng + ($i % 2 ? 0.003 : -0.003),
            ])->save();

            foreach ($data['products'] as $p) {
                $this->product($seller, $p, $categories);
            }
        }

        if ($created > 0 && ! env('DEMO_SELLER_PASSWORD')) {
            $this->command?->warn("Created {$created} demo seller account(s). Their shared password is: {$password}");
            $this->command?->warn('Write it down now — it is not stored anywhere else. (Or set DEMO_SELLER_PASSWORD before seeding.)');
        }
    }

    private function product(Seller $seller, array $p, $categories): void
    {
        $product = Product::firstOrNew(['seller_id' => $seller->id, 'name_en' => $p['en']]);
        $isNew = ! $product->exists;

        $product->fill([
            'category_id' => $categories[$p['category']] ?? $categories['others'] ?? $categories->first(),
            'name_fil' => $p['fil'],
            'name_bisaya' => $p['bsy'],
            'description_en' => $p['desc'],
            'story' => $p['story'] ?? null,
            'price' => $p['price'],
            'min_order' => 1,
            'max_order' => 20,
            'active' => true,
            'seasonal' => false,
            'thumbnail' => $p['image'] ?? null,
        ]);
        // Stock and the featured flag are only set the first time, so a
        // re-run never undoes sales or an admin's featuring choice.
        if ($isNew) {
            $product->stock = $p['stock'];
            $product->featured = $p['featured'] ?? false;
        }
        $product->save();

        if (! empty($p['image'])) {
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 0],
                ['path' => $p['image']]
            );
        }

        // Authenticity seal + QR, same as ProductSeeder.
        $seal = $product->authenticitySeal ?? AuthenticitySeal::create([
            'product_id' => $product->id,
            'qr_code' => Str::uuid()->toString(),
        ]);
        Storage::disk(config('filesystems.public_disk'))->put(
            "qrcodes/{$seal->qr_code}.svg",
            QrCode::format('svg')->size(300)->generate(url("/verify/{$seal->qr_code}"))
        );
    }

    /**
     * Two stalls per town. `image` is set only where a bundled photo in
     * public/images/seed actually shows that product; the rest use the
     * category-icon placeholder.
     */
    private const SELLERS = [
        // ── Carrascal ───────────────────────────────────────────────────
        [
            'email' => 'nena.seafood@smartmarket.ph', 'owner' => 'Nena Ybañez',
            'business' => "Nena's Pasalubong Seafood", 'municipality' => 'Carrascal',
            'barangay' => 'Embarcadero (Pob.)', 'purok' => 'Purok 2',
            'bio' => 'Sun-dried and smoked seafood from the Carrascal shoreline, packed fresh every week.',
            'products' => [
                ['en' => 'Dried Squid (250g)', 'fil' => 'Tuyong Pusit', 'bsy' => 'Uga nga Nokos', 'category' => 'preserved', 'price' => 280, 'stock' => 40, 'featured' => true,
                 'desc' => 'Sun-dried squid, cleaned and lightly salted. Great grilled or fried.', 'story' => 'Caught by local fishers and dried on bamboo racks by the shore.'],
                ['en' => 'Dried Danggit (250g)', 'fil' => 'Tuyong Danggit', 'bsy' => 'Uga nga Danggit', 'category' => 'preserved', 'price' => 220, 'stock' => 50,
                 'desc' => 'Split and sun-dried rabbitfish — crispy breakfast favourite with garlic rice.'],
                ['en' => 'Smoked Fish Tinapa (6 pcs)', 'fil' => 'Tinapa', 'bsy' => 'Tinapa', 'category' => 'preserved', 'price' => 120, 'stock' => 35,
                 'desc' => 'Whole fish smoked over coconut husk for a deep, savoury flavour.'],
                ['en' => 'Shrimp Paste Bagoong (250g jar)', 'fil' => 'Bagoong Alamang', 'bsy' => 'Ginamos nga Hipon', 'category' => 'preserved', 'price' => 95, 'stock' => 60,
                 'desc' => 'Sautéed shrimp paste, sweet-salty. Perfect with green mango.'],
                ['en' => 'Fresh Lato Seaweed (per pack)', 'fil' => 'Lato', 'bsy' => 'Lato', 'category' => 'produce', 'price' => 50, 'stock' => 30,
                 'desc' => 'Sea grapes harvested the same morning. Best eaten fresh with vinegar and tomatoes.'],
            ],
        ],
        [
            'email' => 'taganito.weavers@smartmarket.ph', 'owner' => 'Rosalie Montero',
            'business' => 'Tag-anito Weavers', 'municipality' => 'Carrascal',
            'barangay' => 'Tag-anito', 'purok' => 'Purok 4',
            'bio' => 'A group of women weavers making mats, bags and baskets from local fibres.',
            'products' => [
                ['en' => 'Pandan Sleeping Mat (Banig)', 'fil' => 'Banig', 'bsy' => 'Banig', 'category' => 'woven', 'price' => 650, 'stock' => 12, 'featured' => true,
                 'desc' => 'Double-size mat hand-woven from dried pandan leaves. Cool to sleep on.', 'story' => 'Each banig takes about four days to weave by hand.'],
                ['en' => 'Abaca Placemat Set (4 pcs)', 'fil' => 'Placemat na Abaka', 'bsy' => 'Placemat nga Abaka', 'category' => 'woven', 'price' => 380, 'stock' => 20, 'image' => 'seed/abaca.jpg',
                 'desc' => 'Natural abaca placemats in earth tones, 30 x 45 cm each.'],
                ['en' => 'Rattan Fruit Basket', 'fil' => 'Basket na Yantok', 'bsy' => 'Basket nga Uway', 'category' => 'handicrafts', 'price' => 300, 'stock' => 18, 'image' => 'seed/basket.jpg',
                 'desc' => 'Sturdy round rattan basket for fruit, bread or market use.'],
                ['en' => 'Nito Coin Purse', 'fil' => 'Pitaka na Nito', 'bsy' => 'Pitaka nga Nito', 'category' => 'handicrafts', 'price' => 150, 'stock' => 30,
                 'desc' => 'Small zippered purse woven from nito vine. Light and durable.'],
                ['en' => 'Buri Market Bag', 'fil' => 'Bayong na Buri', 'bsy' => 'Bayong nga Buri', 'category' => 'woven', 'price' => 250, 'stock' => 25,
                 'desc' => 'Roomy buri palm bayong with handles — the classic eco market bag.'],
            ],
        ],

        // ── Cantilan ────────────────────────────────────────────────────
        [
            'email' => 'magosilom.rice@smartmarket.ph', 'owner' => 'Danilo Ortiz',
            'business' => 'Magosilom Rice Farm', 'municipality' => 'Cantilan',
            'barangay' => 'Magosilom (Pob.)', 'purok' => 'Purok 1',
            'bio' => 'Family rice farm in the Cantilan lowlands, milling to order.',
            'products' => [
                ['en' => 'Well-Milled Rice (5kg)', 'fil' => 'Bigas (5kg)', 'bsy' => 'Bugas (5kg)', 'category' => 'produce', 'price' => 275, 'stock' => 60, 'featured' => true,
                 'desc' => 'Freshly milled local rice, soft and fragrant when cooked.', 'story' => 'Grown and milled by our family in Magosilom.'],
                ['en' => 'Brown Rice (2kg)', 'fil' => 'Pulang Bigas', 'bsy' => 'Pula nga Bugas', 'category' => 'produce', 'price' => 160, 'stock' => 40,
                 'desc' => 'Unpolished brown rice — more fibre, nutty taste.'],
                ['en' => 'Pinipig (250g)', 'fil' => 'Pinipig', 'bsy' => 'Pinipig', 'category' => 'delicacies', 'price' => 85, 'stock' => 35,
                 'desc' => 'Pounded toasted young rice. Add to halo-halo, hot chocolate or champorado.'],
                ['en' => 'Glutinous Rice (2kg)', 'fil' => 'Malagkit', 'bsy' => 'Pilit', 'category' => 'produce', 'price' => 180, 'stock' => 30,
                 'desc' => 'Sticky rice for suman, biko and other kakanin.'],
                ['en' => 'Roasted Rice Coffee (200g)', 'fil' => 'Kapeng Bigas', 'bsy' => 'Kape nga Bugas', 'category' => 'others', 'price' => 110, 'stock' => 25,
                 'desc' => 'Caffeine-free coffee alternative from slow-roasted rice.'],
            ],
        ],
        [
            'email' => 'lola.ising@smartmarket.ph', 'owner' => 'Isidra Plaza',
            'business' => "Lola Ising's Kakanin", 'municipality' => 'Cantilan',
            'barangay' => 'Lininti-an (Pob.)', 'purok' => 'Purok 3',
            'bio' => 'Native rice cakes cooked the old way, every morning.',
            'products' => [
                ['en' => 'Bibingka (per piece)', 'fil' => 'Bibingka', 'bsy' => 'Bibingka', 'category' => 'delicacies', 'price' => 45, 'stock' => 50, 'image' => 'seed/bibingka.jpg', 'featured' => true,
                 'desc' => 'Rice cake baked in banana leaves with salted egg and grated coconut.'],
                ['en' => 'Suman sa Ibos (bundle of 5)', 'fil' => 'Suman', 'bsy' => 'Suman sa Ibos', 'category' => 'delicacies', 'price' => 50, 'stock' => 60, 'image' => 'seed/suman.jpg',
                 'desc' => 'Sticky rice and coconut milk wrapped in palm leaves.'],
                ['en' => 'Budbud Kabog (5 pcs)', 'fil' => 'Budbud Kabog', 'bsy' => 'Budbud Kabog', 'category' => 'delicacies', 'price' => 60, 'stock' => 40,
                 'desc' => 'Millet rice cake, a Visayan classic. Pairs well with hot chocolate.'],
                ['en' => 'Moron Chocolate Rice Cake (5 pcs)', 'fil' => 'Moron', 'bsy' => 'Moron', 'category' => 'delicacies', 'price' => 75, 'stock' => 30,
                 'desc' => 'Swirled chocolate and plain sticky rice rolled in banana leaf.'],
                ['en' => 'Bukayo Coconut Candy (pack)', 'fil' => 'Bukayo', 'bsy' => 'Bukayo', 'category' => 'coconut', 'price' => 55, 'stock' => 45,
                 'desc' => 'Sweet young-coconut strips cooked in brown sugar.'],
            ],
        ],

        // ── Madrid ──────────────────────────────────────────────────────
        [
            'email' => 'quirino.cocofarm@smartmarket.ph', 'owner' => 'Ernesto Lagura',
            'business' => 'Quirino Coco Farm', 'municipality' => 'Madrid',
            'barangay' => 'Quirino (Pob.)', 'purok' => 'Purok 5',
            'bio' => 'Coconut products made on our own farm, from tuba to oil.',
            'products' => [
                ['en' => 'Virgin Coconut Oil (500ml)', 'fil' => 'Langis ng Niyog', 'bsy' => 'Lana sa Lubi', 'category' => 'coconut', 'price' => 320, 'stock' => 30, 'image' => 'seed/coconut-oil.jpg', 'featured' => true,
                 'desc' => 'Cold-pressed from fresh coconuts. For cooking, hair and skin.'],
                ['en' => 'Tuba Coconut Vinegar (1L)', 'fil' => 'Sukang Tuba', 'bsy' => 'Suka nga Tuba', 'category' => 'preserved', 'price' => 90, 'stock' => 50, 'image' => 'seed/vinegar.jpg',
                 'desc' => 'Naturally fermented coconut sap vinegar. Great for kinilaw.'],
                ['en' => 'Coconut Sugar (250g)', 'fil' => 'Asukal ng Niyog', 'bsy' => 'Asukar sa Lubi', 'category' => 'coconut', 'price' => 130, 'stock' => 35,
                 'desc' => 'Low-GI sugar from evaporated coconut sap, caramel-like taste.'],
                ['en' => 'Coconut Husk Floor Polisher (Bunot)', 'fil' => 'Bunot', 'bsy' => 'Bunot', 'category' => 'handicrafts', 'price' => 80, 'stock' => 25,
                 'desc' => 'Traditional coconut-husk floor scrubber, ready to use.'],
                ['en' => 'Coco Jam (250g jar)', 'fil' => 'Matamis na Bao', 'bsy' => 'Latik nga Lubi', 'category' => 'coconut', 'price' => 95, 'stock' => 40,
                 'desc' => 'Thick coconut jam — spread on pandesal or pair with kakanin.'],
            ],
        ],
        [
            'email' => 'bayogo.bamboo@smartmarket.ph', 'owner' => 'Romeo Sanchez',
            'business' => 'Bayogo Bamboo Crafts', 'municipality' => 'Madrid',
            'barangay' => 'Bayogo', 'purok' => 'Purok 2',
            'bio' => 'Father-and-son bamboo workshop making useful things for the home.',
            'products' => [
                ['en' => 'Bamboo Serving Tray', 'fil' => 'Trey na Kawayan', 'bsy' => 'Trey nga Kawayan', 'category' => 'bamboo', 'price' => 300, 'stock' => 15, 'image' => 'seed/bamboo.webp', 'featured' => true,
                 'desc' => 'Hand-sanded bamboo tray, 30 x 20 cm, food-safe finish.'],
                ['en' => 'Winnowing Tray (Nigo)', 'fil' => 'Bilao', 'bsy' => 'Nigo', 'category' => 'bamboo', 'price' => 180, 'stock' => 20, 'image' => 'seed/winnowing.jpg',
                 'desc' => 'Woven bamboo nigo for cleaning rice — or as wall decor.'],
                ['en' => 'Walis Tingting Broom', 'fil' => 'Walis Tingting', 'bsy' => 'Silhig Tukog', 'category' => 'handicrafts', 'price' => 70, 'stock' => 40, 'image' => 'seed/broom.jpg',
                 'desc' => 'Stiff coconut-midrib broom for yards and outdoor sweeping.'],
                ['en' => 'Bamboo Wind Chime', 'fil' => 'Kampanilya na Kawayan', 'bsy' => 'Kampanilya nga Kawayan', 'category' => 'bamboo', 'price' => 220, 'stock' => 12,
                 'desc' => 'Five tuned bamboo tubes with a soft, hollow sound.'],
                ['en' => 'Bamboo Cup Set (4 pcs)', 'fil' => 'Tasa na Kawayan', 'bsy' => 'Baso nga Kawayan', 'category' => 'bamboo', 'price' => 240, 'stock' => 18,
                 'desc' => 'Reusable bamboo cups, sealed for cold drinks.'],
            ],
        ],

        // ── Carmen ──────────────────────────────────────────────────────
        [
            'email' => 'hinapoyan.bees@smartmarket.ph', 'owner' => 'Teresita Gonzaga',
            'business' => 'Hinapoyan Bee Farm', 'municipality' => 'Carmen',
            'barangay' => 'Hinapoyan', 'purok' => 'Purok 6',
            'bio' => 'Small apiary in the Carmen uplands. Raw honey, never heated.',
            'products' => [
                ['en' => 'Raw Wild Honey (500ml)', 'fil' => 'Pulot-Pukyutan', 'bsy' => 'Dugos', 'category' => 'honey', 'price' => 420, 'stock' => 25, 'image' => 'seed/honey.jpg', 'featured' => true,
                 'desc' => 'Unfiltered raw honey from forest flowers.', 'story' => 'Harvested by hand only when the combs are fully capped.'],
                ['en' => 'Honeycomb Chunk (250g)', 'fil' => 'Bahay-Pukyutan', 'bsy' => 'Balay sa Putyokan', 'category' => 'honey', 'price' => 350, 'stock' => 15,
                 'desc' => 'Edible honeycomb straight from the frame.'],
                ['en' => 'Bee Pollen (100g)', 'fil' => 'Bee Pollen', 'bsy' => 'Bee Pollen', 'category' => 'honey', 'price' => 280, 'stock' => 20,
                 'desc' => 'Dried bee pollen granules — sprinkle on fruit or oatmeal.'],
                ['en' => 'Beeswax Lip Balm', 'fil' => 'Lip Balm na Pagkit', 'bsy' => 'Lip Balm nga Talo', 'category' => 'honey', 'price' => 95, 'stock' => 40,
                 'desc' => 'Beeswax and coconut oil lip balm, unscented.'],
                ['en' => 'Honey Calamansi Concentrate (350ml)', 'fil' => 'Pulot at Kalamansi', 'bsy' => 'Dugos ug Lemonsito', 'category' => 'preserved', 'price' => 180, 'stock' => 30,
                 'desc' => 'Mix with water for a refreshing honey-calamansi drink.'],
            ],
        ],
        [
            'email' => 'antao.garden@smartmarket.ph', 'owner' => 'Joel Cuenca',
            'business' => 'Antao Organic Garden', 'municipality' => 'Carmen',
            'barangay' => 'Antao', 'purok' => 'Purok 1',
            'bio' => 'Vegetables and root crops grown without chemical pesticides.',
            'products' => [
                ['en' => 'Sweet Potato (per kg)', 'fil' => 'Kamote', 'bsy' => 'Kamote', 'category' => 'produce', 'price' => 40, 'stock' => 100, 'image' => 'seed/kamote.jpg',
                 'desc' => 'Freshly dug orange-flesh sweet potato.'],
                ['en' => 'Purple Yam Ube (per kg)', 'fil' => 'Ube', 'bsy' => 'Ubi', 'category' => 'produce', 'price' => 90, 'stock' => 60, 'featured' => true,
                 'desc' => 'Deep-purple ube for halaya, cakes and kakanin.'],
                ['en' => 'Lakatan Banana (per hand)', 'fil' => 'Saging na Lakatan', 'bsy' => 'Saging nga Lakatan', 'category' => 'produce', 'price' => 70, 'stock' => 50,
                 'desc' => 'Sweet, ripe lakatan bananas, about 8-10 per hand.'],
                ['en' => 'Calamansi (per kg)', 'fil' => 'Kalamansi', 'bsy' => 'Lemonsito', 'category' => 'produce', 'price' => 60, 'stock' => 70,
                 'desc' => 'Juicy calamansi for drinks, dips and marinades.'],
                ['en' => 'Papaya Atsara (300g jar)', 'fil' => 'Atsarang Papaya', 'bsy' => 'Atsara nga Kapayas', 'category' => 'preserved', 'price' => 80, 'stock' => 45, 'image' => 'seed/atsara.jpg',
                 'desc' => 'Pickled green papaya with carrots and peppers.'],
            ],
        ],

        // ── Lanuza ──────────────────────────────────────────────────────
        [
            'email' => 'lanuzabay.seafood@smartmarket.ph', 'owner' => 'Marivic Espinosa',
            'business' => 'Lanuza Bay Seafood', 'municipality' => 'Lanuza',
            'barangay' => 'Zone II (Pob.)', 'purok' => 'Purok 3',
            'bio' => 'Bottled and dried seafood from Lanuza Bay.',
            'products' => [
                ['en' => 'Spanish-Style Bottled Sardines (230g)', 'fil' => 'Sardinas sa Bote', 'bsy' => 'Sardinas sa Botelya', 'category' => 'preserved', 'price' => 190, 'stock' => 35, 'featured' => true,
                 'desc' => 'Tender sardines in olive oil with chili and pickles.'],
                ['en' => 'Smoked Tuna Flakes (200g)', 'fil' => 'Tinapang Tuna', 'bsy' => 'Tinapa nga Tambakol', 'category' => 'preserved', 'price' => 150, 'stock' => 30,
                 'desc' => 'Smoked yellowfin flakes — ready for sandwiches or pasta.'],
                ['en' => 'Dried Fish Mix (250g)', 'fil' => 'Halo-halong Tuyo', 'bsy' => 'Bulad nga Sinagol', 'category' => 'preserved', 'price' => 170, 'stock' => 40,
                 'desc' => 'Assorted sun-dried fish from the morning catch.'],
                ['en' => 'Fish Crackers (200g)', 'fil' => 'Fish Crackers', 'bsy' => 'Kropek nga Isda', 'category' => 'delicacies', 'price' => 85, 'stock' => 50,
                 'desc' => 'Crunchy crackers made with real fish — great with vinegar dip.'],
                ['en' => 'Kinilaw Spice Pack', 'fil' => 'Pampalasa sa Kinilaw', 'bsy' => 'Panakot sa Kinilaw', 'category' => 'others', 'price' => 65, 'stock' => 30,
                 'desc' => 'Ginger, onion, chili and tuba vinegar — everything for kinilaw except the fish.'],
            ],
        ],
        [
            'email' => 'sibahay.crafts@smartmarket.ph', 'owner' => 'Kristine Lumanog',
            'business' => 'Sibahay Crafts & Souvenirs', 'municipality' => 'Lanuza',
            'barangay' => 'Sibahay', 'purok' => 'Purok 2',
            'bio' => 'Surf-town souvenirs and handmade gifts from Lanuza.',
            'products' => [
                ['en' => 'Mini Surfboard Wall Decor', 'fil' => 'Dekorasyong Surfboard', 'bsy' => 'Dekorasyon nga Surfboard', 'category' => 'handicrafts', 'price' => 350, 'stock' => 15, 'featured' => true,
                 'desc' => 'Hand-painted wooden surfboard, 40 cm — a Lanuza surf-town keepsake.'],
                ['en' => 'Shell Wind Chime', 'fil' => 'Kampanilya na Kabibe', 'bsy' => 'Kampanilya nga Kinhason', 'category' => 'handicrafts', 'price' => 200, 'stock' => 20,
                 'desc' => 'Capiz and seashell chime strung on driftwood.'],
                ['en' => 'Wooden Keychain (set of 3)', 'fil' => 'Keychain na Kahoy', 'bsy' => 'Keychain nga Kahoy', 'category' => 'handicrafts', 'price' => 99, 'stock' => 60,
                 'desc' => 'Laser-engraved Lanuza keychains, perfect as pasalubong.'],
                ['en' => 'Abaca Tote Bag', 'fil' => 'Tote Bag na Abaka', 'bsy' => 'Tote Bag nga Abaka', 'category' => 'woven', 'price' => 420, 'stock' => 12,
                 'desc' => 'Woven abaca tote with cotton lining and inside pocket.'],
                ['en' => 'Buri Sun Hat', 'fil' => 'Sombrerong Buri', 'bsy' => 'Kalo nga Buri', 'category' => 'woven', 'price' => 180, 'stock' => 25,
                 'desc' => 'Wide-brim buri palm hat for the beach and the farm.'],
            ],
        ],
    ];
}
