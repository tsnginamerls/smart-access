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
 * Demo storefront content: five verified sellers in each service town
 * (Carrascal, Cantilan, Madrid, Carmen, Lanuza) — 25 stalls — each selling
 * five handicrafts or native delicacies.
 *
 * Safe to run more than once (accounts by email, products by name + seller)
 * and safe on production: the accounts do NOT get the well-known `password`.
 * They share DEMO_SELLER_PASSWORD when that is set, otherwise one random
 * password, printed once when the accounts are first created. Setting
 * DEMO_SELLER_PASSWORD and re-running also moves the existing demo accounts
 * onto it, so a lost random password can be replaced. Phone numbers
 * use the unassigned 0900 prefix (like the seeded admin) so no order SMS
 * reaches a real person.
 *
 *   php artisan db:seed --class=MunicipalSellersSeeder --force
 */
class MunicipalSellersSeeder extends Seeder
{
    /** Spreads a town's five stalls around its centre so their map pins don't overlap. */
    private const PIN_OFFSETS = [[-0.004, -0.003], [0.004, 0.003], [0.006, -0.004], [-0.005, 0.005], [0.001, 0.007]];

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
        $reset = 0;
        $perTown = [];

        foreach (self::SELLERS as $i => $data) {
            // withTrashed: a demo seller an admin deleted stays deleted.
            $user = User::withTrashed()->where('email', $data['email'])->first();
            if ($user?->trashed()) {
                continue;
            }

            if (! $user) {
                $user = new User();
                $user->forceFill([
                    'name' => $data['owner'],
                    'email' => $data['email'],
                    'phone' => $this->freePhone($i + 1),
                    'password' => $hash,
                    'role' => 'seller',
                    'purok' => $data['purok'],
                    'barangay' => $data['barangay'],
                    'municipality' => $data['municipality'],
                    'id_verification_status' => 'verified',
                    'id_verified_at' => now(),
                    'id_verified_by' => $admin?->id,
                    'terms_accepted_at' => now(),
                    'terms_version' => \App\Services\SellerTerms::version(),
                ])->save();
                $created++;
            } elseif (env('DEMO_SELLER_PASSWORD') && ! Hash::check($password, $user->password)) {
                // Setting DEMO_SELLER_PASSWORD and re-running gives the existing
                // demo accounts a known password (the random one is shown only once).
                $user->forceFill(['password' => $hash])->save();
                $reset++;
            }

            [$lat, $lng] = Locations::center($data['municipality']);
            $n = $perTown[$data['municipality']] = ($perTown[$data['municipality']] ?? -1) + 1;
            [$dLat, $dLng] = self::PIN_OFFSETS[$n % count(self::PIN_OFFSETS)];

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
                'latitude' => $lat + $dLat,
                'longitude' => $lng + $dLng,
            ])->save();

            foreach ($data['products'] as $k => $row) {
                // The first product of the first two stalls in each town is featured.
                $this->product($seller, $row, $categories, $k === 0 && $n < 2);
            }
        }

        if ($created > 0 && ! env('DEMO_SELLER_PASSWORD')) {
            $this->command?->warn("Created {$created} demo seller account(s). Their shared password is: {$password}");
            $this->command?->warn('Write it down now — it is not stored anywhere else. (Or set DEMO_SELLER_PASSWORD before seeding.)');
        }
        if ($reset > 0) {
            $this->command?->info("{$reset} existing demo seller account(s) now use DEMO_SELLER_PASSWORD.");
        }
    }

    /** Empty, or one of the bundled demo photos (public/images/seed). */
    private function isDemoPhoto(?string $path): bool
    {
        return blank($path) || str_starts_with($path, 'seed/');
    }

    /** 0900000-01NN (unassigned prefix); skips any number already taken, deleted accounts included. */
    private function freePhone(int $n): string
    {
        do {
            $phone = sprintf('09000001%03d', $n++);
        } while (User::withTrashed()->where('phone', $phone)->exists());

        return $phone;
    }

    /** @param array{0:string,1:string,2:string,3:string,4:int,5:int,6:string,7?:string} $row en, fil, bisaya, category, price, stock, description, photo */
    private function product(Seller $seller, array $row, $categories, bool $featured): void
    {
        [$en, $fil, $bsy, $category, $price, $stock, $desc] = $row;
        $image = $row[7] ?? null;

        $product = Product::firstOrNew(['seller_id' => $seller->id, 'name_en' => $en]);
        $isNew = ! $product->exists;

        $product->fill([
            'category_id' => $categories[$category] ?? $categories['others'] ?? $categories->first(),
            'name_fil' => $fil,
            'name_bisaya' => $bsy,
            'description_en' => $desc,
            'price' => $price,
            'min_order' => 1,
            'max_order' => 20,
            'active' => true,
            'seasonal' => false,
        ]);
        // Stock and the featured flag are only set the first time, so a
        // re-run never undoes sales or an admin's featuring choice.
        if ($isNew) {
            $product->stock = $stock;
            $product->featured = $featured;
        }
        // A demo photo only fills an empty slot or replaces an older demo
        // photo — never a picture the seller uploaded.
        if ($image && $this->isDemoPhoto($product->thumbnail)) {
            $product->thumbnail = $image;
        }
        $product->save();

        if ($image) {
            $first = $product->images()->orderBy('sort_order')->first();
            if (! $first) {
                ProductImage::create(['product_id' => $product->id, 'path' => $image, 'sort_order' => 0]);
            } elseif ($first->path !== $image && $this->isDemoPhoto($first->path)) {
                $first->update(['path' => $image]);
            }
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
     * Five stalls per town; each product row is
     * [English, Filipino, Bisaya, category slug, price, stock, description, photo?].
     * A photo from public/images/seed is set only where it really shows that
     * product — the rest use the category-icon placeholder.
     */
    private const SELLERS = [
        // ── Carrascal ───────────────────────────────────────────────────
        [
            'email' => 'taganito.weavers@smartmarket.ph', 'owner' => 'Rosalie Montero', 'business' => 'Tag-anito Weavers',
            'municipality' => 'Carrascal', 'barangay' => 'Tag-anito', 'purok' => 'Purok 4',
            'bio' => 'A group of women weavers making mats, bags and baskets from local fibres.',
            'products' => [
                ['Pandan Sleeping Mat (Banig)', 'Banig', 'Banig', 'woven', 650, 12, 'Double-size mat hand-woven from dried pandan leaves. Cool to sleep on.', 'seed/demo-pandan-sleeping-mat.jpg'],
                ['Rattan Fruit Basket', 'Basket na Yantok', 'Basket nga Uway', 'handicrafts', 300, 18, 'Sturdy round rattan basket for fruit, bread or market use.', 'seed/basket.jpg'],
                ['Nito Coin Purse', 'Pitaka na Nito', 'Pitaka nga Nito', 'handicrafts', 150, 30, 'Small zippered purse woven from nito vine. Light and durable.'],
                ['Buri Market Bag (Bayong)', 'Bayong na Buri', 'Bayong nga Buri', 'woven', 250, 25, 'Roomy buri palm bayong with handles — the classic eco market bag.', 'seed/demo-buri-market-bag.jpg'],
                ['Woven Coaster Set (6 pcs)', 'Coaster na Hinabi', 'Coaster nga Hinabol', 'woven', 120, 40, 'Pandan-weave drink coasters that protect tables from heat and water rings.', 'seed/demo-woven-coaster-set.jpg'],
            ],
        ],
        [
            'email' => 'nena.kakanin@smartmarket.ph', 'owner' => 'Nena Ybañez', 'business' => "Nena's Kakanin Corner",
            'municipality' => 'Carrascal', 'barangay' => 'Embarcadero (Pob.)', 'purok' => 'Purok 2',
            'bio' => 'Steamed and baked rice cakes made fresh every morning near the port.',
            'products' => [
                ['Sapin-Sapin (tray)', 'Sapin-Sapin', 'Sapin-Sapin', 'delicacies', 180, 15, 'Layered sticky rice cake in ube, langka and plain flavours, topped with latik.', 'seed/demo-sapin-sapin.jpg'],
                ['Puto (12 pcs)', 'Puto', 'Puto', 'delicacies', 90, 30, 'Soft steamed rice cakes with a slice of cheese on top.', 'seed/demo-puto.jpg'],
                ['Kutsinta (12 pcs)', 'Kutsinta', 'Kutsinta', 'delicacies', 80, 30, 'Chewy brown rice cakes served with freshly grated coconut.', 'seed/demo-kutsinta.jpg'],
                ['Palitaw (10 pcs)', 'Palitaw', 'Palitaw', 'delicacies', 70, 25, 'Flat rice dumplings rolled in coconut, sugar and toasted sesame.', 'seed/demo-palitaw.jpg'],
                ['Cassava Cake (tray)', 'Cassava Cake', 'Cassava Cake', 'delicacies', 200, 15, 'Baked grated cassava with coconut milk and a creamy custard top.', 'seed/demo-cassava-cake.jpg'],
            ],
        ],
        [
            'email' => 'adlay.bamboo@smartmarket.ph', 'owner' => 'Ramil Dumanon', 'business' => 'Adlay Bamboo Works',
            'municipality' => 'Carrascal', 'barangay' => 'Adlay', 'purok' => 'Purok 1',
            'bio' => 'Bamboo cut from our own grove, cured and shaped by hand.',
            'products' => [
                ['Bamboo Serving Tray', 'Trey na Kawayan', 'Trey nga Kawayan', 'bamboo', 300, 15, 'Hand-sanded bamboo tray, 30 x 20 cm, food-safe finish.', 'seed/bamboo.webp'],
                ['Bamboo Lamp Shade', 'Lampara na Kawayan', 'Lampara nga Kawayan', 'bamboo', 450, 10, 'Woven bamboo pendant shade that casts a warm patterned light.', 'seed/demo-bamboo-lamp-shade.jpg'],
                ['Bamboo Pen Holder', 'Lalagyan ng Panulat', 'Butanganan sa Bolpen', 'bamboo', 90, 35, 'Desk organiser cut from a single bamboo node.', 'seed/demo-bamboo-pen-holder.jpg'],
                ['Bamboo Flute', 'Plawta na Kawayan', 'Plawta nga Kawayan', 'bamboo', 160, 20, 'Six-hole bamboo flute, tuned and ready to play.', 'seed/demo-bamboo-flute.jpg'],
                ['Bamboo Utensil Set', 'Kubyertos na Kawayan', 'Kubyertos nga Kawayan', 'bamboo', 140, 30, 'Spoon, fork and chopsticks in a cloth pouch — reusable and light.', 'seed/demo-bamboo-utensil-set.jpg'],
            ],
        ],
        [
            'email' => 'doyos.pasalubong@smartmarket.ph', 'owner' => 'Lorna Bacus', 'business' => 'Doyos Pasalubong',
            'municipality' => 'Carrascal', 'barangay' => 'Doyos (Pob.)', 'purok' => 'Purok 3',
            'bio' => 'Biscuits and sweets to bring home from Carrascal.',
            'products' => [
                ['Rosquillos (pack of 20)', 'Rosquillos', 'Rosquillos', 'delicacies', 95, 40, 'Crisp flower-shaped cookies, lightly sweet.', 'seed/demo-rosquillos.jpg'],
                ['Otap (pack of 15)', 'Otap', 'Otap', 'delicacies', 85, 40, 'Flaky oval puff pastry with a sugar glaze.', 'seed/demo-otap.jpg'],
                ['Peanut Brittle Panutsa (pack)', 'Panutsa', 'Panutsa', 'delicacies', 75, 35, 'Toasted peanuts set in caramelised coconut sugar.', 'seed/demo-peanut-brittle-panutsa.jpg'],
                ['Polvoron (box of 12)', 'Polvoron', 'Polvoron', 'delicacies', 120, 30, 'Crumbly milk-and-toasted-flour candy, each piece wrapped.', 'seed/demo-polvoron.jpg'],
                ['Banana Chips (250g)', 'Banana Chips', 'Banana Chips', 'delicacies', 70, 50, 'Thin saba slices fried and glazed with brown sugar.', 'seed/demo-banana-chips.jpg'],
            ],
        ],
        [
            'email' => 'dahican.shellcrafts@smartmarket.ph', 'owner' => 'Joseph Alcala', 'business' => 'Dahican Shell Crafts',
            'municipality' => 'Carrascal', 'barangay' => 'Dahican', 'purok' => 'Purok 5',
            'bio' => 'Decor made from shells, coconut and driftwood gathered along the coast.',
            'products' => [
                ['Shell Picture Frame', 'Frame na Kabibe', 'Frame nga Kinhason', 'handicrafts', 220, 15, 'Photo frame (4R) bordered with small natural shells.'],
                ['Capiz Candle Holder', 'Lalagyan ng Kandila na Capiz', 'Butanganan sa Kandila nga Capiz', 'handicrafts', 180, 20, 'Translucent capiz-shell holder that glows warmly when lit.', 'seed/demo-capiz-candle-holder.jpg'],
                ['Coconut Shell Bowl', 'Mangkok na Bao', 'Panaksan nga Bagol', 'handicrafts', 130, 30, 'Polished coconut-shell bowl for snacks or keys.', 'seed/demo-coconut-shell-bowl.jpg'],
                ['Driftwood Key Holder', 'Sabitan ng Susi', 'Sabitanan sa Yawi', 'handicrafts', 190, 15, 'Wall key holder made from sea-smoothed driftwood, four hooks.'],
                ['Shell Necklace', 'Kwintas na Kabibe', 'Kuwintas nga Kinhason', 'handicrafts', 110, 40, 'Handstrung necklace of small cowrie shells.', 'seed/demo-shell-necklace.jpg'],
            ],
        ],

        // ── Cantilan ────────────────────────────────────────────────────
        [
            'email' => 'lola.ising@smartmarket.ph', 'owner' => 'Isidra Plaza', 'business' => "Lola Ising's Kakanin",
            'municipality' => 'Cantilan', 'barangay' => 'Lininti-an (Pob.)', 'purok' => 'Purok 3',
            'bio' => 'Native rice cakes cooked the old way, every morning.',
            'products' => [
                ['Bibingka (per piece)', 'Bibingka', 'Bibingka', 'delicacies', 45, 50, 'Rice cake baked in banana leaves with salted egg and grated coconut.', 'seed/bibingka.jpg'],
                ['Suman sa Ibos (bundle of 5)', 'Suman', 'Suman sa Ibos', 'delicacies', 50, 60, 'Sticky rice and coconut milk wrapped in palm leaves.', 'seed/suman.jpg'],
                ['Budbud Kabog (5 pcs)', 'Budbud Kabog', 'Budbud Kabog', 'delicacies', 60, 40, 'Millet rice cake, a Visayan classic. Pairs well with hot chocolate.', 'seed/demo-budbud-kabog.jpg'],
                ['Moron Chocolate Rice Cake (5 pcs)', 'Moron', 'Moron', 'delicacies', 75, 30, 'Swirled chocolate and plain sticky rice rolled in banana leaf.'],
                ['Bukayo Coconut Candy (pack)', 'Bukayo', 'Bukayo', 'delicacies', 55, 45, 'Sweet young-coconut strips cooked in brown sugar.', 'seed/demo-bukayo-coconut-candy.jpg'],
            ],
        ],
        [
            'email' => 'bugsukan.woodcraft@smartmarket.ph', 'owner' => 'Arnel Tumampos', 'business' => 'Bugsukan Woodcraft',
            'municipality' => 'Cantilan', 'barangay' => 'Bugsukan', 'purok' => 'Purok 2',
            'bio' => 'Kitchenware and carvings from fallen and reclaimed local wood.',
            'products' => [
                ['Wooden Cooking Spoon Set (3 pcs)', 'Sandok na Kahoy', 'Luwag nga Kahoy', 'handicrafts', 180, 25, 'Ladle, spatula and stirring spoon carved from one hardwood batch.', 'seed/demo-wooden-cooking-spoon-set.jpg'],
                ['Wooden Chopping Board', 'Sangkalan', 'Tadtaranan', 'handicrafts', 350, 15, 'Thick end-grain chopping board, oiled and food-safe.', 'seed/demo-wooden-chopping-board.jpg'],
                ['Carved Carabao Figurine', 'Inukit na Kalabaw', 'Kinulit nga Kabaw', 'handicrafts', 400, 10, 'Hand-carved carabao, about 15 cm long — a farm-country keepsake.', 'seed/demo-carved-carabao-figurine.jpg'],
                ['Wooden Salad Bowl', 'Mangkok na Kahoy', 'Panaksan nga Kahoy', 'handicrafts', 320, 12, 'Turned wooden bowl, 25 cm across, for salads and fruit.', 'seed/demo-wooden-salad-bowl.jpg'],
                ['Wooden Coaster Set (4 pcs)', 'Coaster na Kahoy', 'Coaster nga Kahoy', 'handicrafts', 150, 30, 'Round-cut wood coasters with a natural bark edge.'],
            ],
        ],
        [
            'email' => 'magosilom.sweets@smartmarket.ph', 'owner' => 'Danilo Ortiz', 'business' => 'Magosilom Sweets',
            'municipality' => 'Cantilan', 'barangay' => 'Magosilom (Pob.)', 'purok' => 'Purok 1',
            'bio' => 'Milk candies and home-made jams from fresh carabao milk.',
            'products' => [
                ['Pastillas de Leche (box of 20)', 'Pastillas', 'Pastillas', 'delicacies', 130, 35, 'Soft milk candy from carabao milk, wrapped in paper.', 'seed/demo-pastillas-de-leche.jpg'],
                ['Yema (box of 15)', 'Yema', 'Yema', 'delicacies', 110, 35, 'Egg-yolk and milk custard candy coated in caramelised sugar.', 'seed/demo-yema.jpg'],
                ['Ube Halaya (350g jar)', 'Ube Halaya', 'Ube Halaya', 'delicacies', 160, 25, 'Smooth purple-yam jam cooked slowly with milk and butter.', 'seed/demo-ube-halaya.jpg'],
                ['Leche Flan (llanera)', 'Leche Flan', 'Leche Flan', 'delicacies', 150, 20, 'Rich steamed custard with a dark caramel top.', 'seed/demo-leche-flan.jpg'],
                ['Tablea Tsokolate (10 tablets)', 'Tablea', 'Tablea', 'delicacies', 120, 30, 'Pure roasted cacao tablets for thick hot chocolate.', 'seed/demo-tablea-tsokolate.jpg'],
            ],
        ],
        [
            'email' => 'tapi.nativebags@smartmarket.ph', 'owner' => 'Gemma Lagrosas', 'business' => 'Tapi Native Bags',
            'municipality' => 'Cantilan', 'barangay' => 'Tapi', 'purok' => 'Purok 4',
            'bio' => 'Handwoven bags and hats from abaca, buri and pandan.',
            'products' => [
                ['Abaca Tote Bag', 'Tote Bag na Abaka', 'Tote Bag nga Abaka', 'woven', 420, 12, 'Woven abaca tote with cotton lining and inside pocket.', 'seed/demo-abaca-tote-bag.jpg'],
                ['Buri Sun Hat', 'Sombrerong Buri', 'Kalo nga Buri', 'woven', 180, 25, 'Wide-brim buri palm hat for the beach and the farm.', 'seed/demo-buri-sun-hat.jpg'],
                ['Pandan Clutch', 'Clutch na Pandan', 'Clutch nga Pandan', 'woven', 280, 15, 'Slim clutch woven from dyed pandan strips, magnetic snap.'],
                ['Rattan Handbag', 'Bag na Yantok', 'Bag nga Uway', 'handicrafts', 550, 8, 'Round rattan handbag with a leather strap.'],
                ['Woven Pencil Case', 'Lalagyan ng Lapis', 'Butanganan sa Lapis', 'woven', 120, 30, 'Zippered pencil case woven from buri.', 'seed/demo-woven-pencil-case.jpg'],
            ],
        ],
        [
            'email' => 'consuelo.bakeshop@smartmarket.ph', 'owner' => 'Mercy Cañedo', 'business' => 'Consuelo Bakeshop',
            'municipality' => 'Cantilan', 'barangay' => 'Consuelo', 'purok' => 'Purok 6',
            'bio' => 'Small-town bakery: ensaymada, hopia and pies baked daily.',
            'products' => [
                ['Ube Hopia (box of 6)', 'Hopiang Ube', 'Hopia nga Ube', 'delicacies', 120, 30, 'Flaky pastry filled with purple-yam paste.', 'seed/demo-ube-hopia.jpg'],
                ['Ensaymada (box of 4)', 'Ensaymada', 'Ensaymada', 'delicacies', 140, 25, 'Soft buttery brioche with sugar and grated cheese.', 'seed/demo-ensaymada.jpg'],
                ['Pianono (roll)', 'Pianono', 'Pianono', 'delicacies', 90, 20, 'Light sponge roll with a sweet butter filling.', 'seed/demo-pianono.jpg'],
                ['Binangkal (pack of 10)', 'Binangkal', 'Binangkal', 'delicacies', 70, 35, 'Fried sesame-coated dough balls — a Visayan merienda.', 'seed/demo-binangkal.jpg'],
                ['Egg Pie (whole)', 'Egg Pie', 'Egg Pie', 'delicacies', 220, 12, 'Creamy egg custard in a crumbly crust, 8-inch.', 'seed/demo-egg-pie.jpg'],
            ],
        ],

        // ── Madrid ──────────────────────────────────────────────────────
        [
            'email' => 'bayogo.bamboo@smartmarket.ph', 'owner' => 'Romeo Sanchez', 'business' => 'Bayogo Bamboo Crafts',
            'municipality' => 'Madrid', 'barangay' => 'Bayogo', 'purok' => 'Purok 2',
            'bio' => 'Father-and-son bamboo workshop making useful things for the home.',
            'products' => [
                ['Winnowing Tray (Nigo)', 'Bilao', 'Nigo', 'bamboo', 180, 20, 'Woven bamboo nigo for cleaning rice — or as wall decor.', 'seed/winnowing.jpg'],
                ['Walis Tingting Broom', 'Walis Tingting', 'Silhig Tukog', 'handicrafts', 70, 40, 'Stiff coconut-midrib broom for yards and outdoor sweeping.', 'seed/broom.jpg'],
                ['Bamboo Wind Chime', 'Kampanilya na Kawayan', 'Kampanilya nga Kawayan', 'bamboo', 220, 12, 'Five tuned bamboo tubes with a soft, hollow sound.', 'seed/demo-bamboo-wind-chime.jpg'],
                ['Bamboo Cup Set (4 pcs)', 'Tasa na Kawayan', 'Baso nga Kawayan', 'bamboo', 240, 18, 'Reusable bamboo cups, sealed for cold drinks.', 'seed/demo-bamboo-cup-set.jpg'],
                ['Bamboo Rice Steamer', 'Pasingawan na Kawayan', 'Lasonan nga Kawayan', 'bamboo', 260, 12, 'Two-tier bamboo steamer for puto, siopao and fish.', 'seed/demo-bamboo-rice-steamer.jpg'],
            ],
        ],
        [
            'email' => 'quirino.delicacies@smartmarket.ph', 'owner' => 'Ernesto Lagura', 'business' => 'Quirino Delicacies',
            'municipality' => 'Madrid', 'barangay' => 'Quirino (Pob.)', 'purok' => 'Purok 5',
            'bio' => 'Coconut-based kakanin and pies from Madrid town proper.',
            'products' => [
                ['Biko (tray)', 'Biko', 'Biko', 'delicacies', 190, 15, 'Sticky rice cooked in coconut milk and brown sugar, topped with latik.', 'seed/demo-biko.jpg'],
                ['Maja Blanca (tray)', 'Maja Blanca', 'Maja Blanca', 'delicacies', 170, 15, 'Coconut-milk pudding with sweet corn, firm and creamy.', 'seed/demo-maja-blanca.jpg'],
                ['Buko Pie (whole)', 'Buko Pie', 'Buko Pie', 'delicacies', 280, 10, 'Young-coconut custard pie with a flaky double crust.', 'seed/demo-buko-pie.jpg'],
                ['Pinasugbo (pack)', 'Pinasugbo', 'Pinasugbo', 'delicacies', 80, 30, 'Crunchy banana slices coated in caramel and sesame seeds.', 'seed/demo-pinasugbo.jpg'],
                ['Kalamay (coconut shell)', 'Kalamay', 'Kalamay', 'delicacies', 120, 25, 'Sticky coconut-and-sugar sweet packed in a halved coconut shell.', 'seed/demo-kalamay.jpg'],
            ],
        ],
        [
            'email' => 'linibonan.pottery@smartmarket.ph', 'owner' => 'Felisa Navarro', 'business' => 'Linibonan Pottery',
            'municipality' => 'Madrid', 'barangay' => 'Linibonan (Pob.)', 'purok' => 'Purok 1',
            'bio' => 'Clay pots and jars shaped by hand and fired in an open kiln.',
            'products' => [
                ['Clay Cooking Pot (Palayok)', 'Palayok', 'Kulon', 'handicrafts', 350, 12, 'Traditional clay pot that keeps rice and stews flavourful.'],
                ['Clay Flower Pot', 'Paso na Luwad', 'Paso nga Yuta', 'handicrafts', 150, 25, 'Hand-thrown terracotta flower pot with drainage hole, 6-inch.'],
                ['Clay Piggy Bank', 'Alkansya na Luwad', 'Alkansiya nga Yuta', 'handicrafts', 120, 30, 'Painted clay alkansya — break it open when it is full.', 'seed/demo-clay-piggy-bank.jpg'],
                ['Clay Water Jar (Banga)', 'Banga', 'Banga', 'handicrafts', 480, 8, 'Large clay jar that keeps drinking water naturally cool.', 'seed/demo-clay-water-jar.jpg'],
                ['Clay Incense Holder', 'Lalagyan ng Insenso', 'Butanganan sa Insenso', 'handicrafts', 90, 30, 'Small leaf-shaped clay holder for incense sticks.'],
            ],
        ],
        [
            'email' => 'sanjuan.snacks@smartmarket.ph', 'owner' => 'Wilma Esteban', 'business' => 'San Juan Native Snacks',
            'municipality' => 'Madrid', 'barangay' => 'San Juan', 'purok' => 'Purok 3',
            'bio' => 'Crunchy native snacks, cooked in small batches.',
            'products' => [
                ['Ube Piaya (pack of 10)', 'Piaya', 'Piaya', 'delicacies', 100, 35, 'Flat bread filled with ube and toasted on a griddle.', 'seed/demo-ube-piaya.jpg'],
                ['Kamote Chips (200g)', 'Kamote Chips', 'Kamote Chips', 'delicacies', 65, 40, 'Thin sweet-potato chips, lightly salted.', 'seed/demo-kamote-chips.jpg'],
                ['Garlic Peanuts (250g)', 'Adobong Mani', 'Adobong Mani', 'delicacies', 80, 40, 'Peanuts fried with whole garlic cloves and a pinch of salt.', 'seed/demo-garlic-peanuts.jpg'],
                ['Masareal Peanut Bars (pack of 10)', 'Masareal', 'Masareal', 'delicacies', 90, 30, 'Ground peanut and sugar bars wrapped in paper.'],
                ['Cassava Kropek (200g)', 'Kropek na Kamoteng-kahoy', 'Kropek nga Balanghoy', 'delicacies', 60, 40, 'Puffy cassava crackers — great with spiced vinegar.', 'seed/demo-cassava-kropek.jpg'],
            ],
        ],
        [
            'email' => 'union.weavers@smartmarket.ph', 'owner' => 'Estela Barrete', 'business' => 'Union Weavers Cooperative',
            'municipality' => 'Madrid', 'barangay' => 'Union', 'purok' => 'Purok 4',
            'bio' => 'A barangay weaving cooperative supporting home-based weavers.',
            'products' => [
                ['Nito Placemat Set (4 pcs)', 'Placemat na Nito', 'Placemat nga Nito', 'woven', 360, 15, 'Fine nito-vine placemats in a natural dark finish.', 'seed/demo-nito-placemat-set.jpg'],
                ['Pandan Hand Fan (Pamaypay)', 'Pamaypay', 'Paypay', 'woven', 60, 50, 'Classic woven hand fan for hot afternoons.'],
                ['Abaca Floor Rug', 'Alpombra na Abaka', 'Alpombra nga Abaka', 'woven', 750, 6, 'Braided abaca rug, 60 x 90 cm, natural colour.'],
                ['Buri Basket with Lid', 'Basket na Buri', 'Basket nga Buri', 'woven', 280, 15, 'Lidded buri storage basket for clothes or toys.', 'seed/demo-buri-basket-with-lid.jpg'],
                ['Woven Wall Basket Set (3 pcs)', 'Dekorasyong Basket', 'Dekorasyon nga Basket', 'woven', 450, 10, 'Three flat woven baskets in different sizes for wall styling.', 'seed/demo-woven-wall-basket-set.jpg'],
            ],
        ],

        // ── Carmen ──────────────────────────────────────────────────────
        [
            'email' => 'carmen.tablea@smartmarket.ph', 'owner' => 'Teresita Gonzaga', 'business' => 'Carmen Tablea House',
            'municipality' => 'Carmen', 'barangay' => 'Carmen (Pob.)', 'purok' => 'Purok 6',
            'bio' => 'Cacao from upland Carmen farms, roasted and ground by hand.',
            'products' => [
                ['Pure Tablea (20 tablets)', 'Tablea', 'Tablea', 'delicacies', 200, 30, 'Stone-ground pure cacao tablets for sikwate and champorado.', 'seed/demo-pure-tablea.jpg'],
                ['Champorado Kit', 'Champorado Kit', 'Champorado Kit', 'delicacies', 150, 25, 'Glutinous rice and tablea in one pack — just add water and milk.', 'seed/demo-champorado-kit.jpg'],
                ['Cacao Nibs (150g)', 'Cacao Nibs', 'Cacao Nibs', 'delicacies', 180, 20, 'Roasted crushed cacao beans for baking or yoghurt.', 'seed/demo-cacao-nibs.jpg'],
                ['Chocolate Polvoron (box of 12)', 'Polvoron na Tsokolate', 'Polvoron nga Tsokolate', 'delicacies', 130, 30, 'Crumbly polvoron made with local tablea.', 'seed/demo-chocolate-polvoron.jpg'],
                ['Tablea Brownies (box of 6)', 'Brownies', 'Brownies', 'delicacies', 160, 20, 'Fudgy brownies baked with pure Carmen cacao.', 'seed/demo-tablea-brownies.jpg'],
            ],
        ],
        [
            'email' => 'antao.abaca@smartmarket.ph', 'owner' => 'Joel Cuenca', 'business' => 'Antao Abaca Crafts',
            'municipality' => 'Carmen', 'barangay' => 'Antao', 'purok' => 'Purok 1',
            'bio' => 'Abaca from our own plants, stripped, dried and woven at home.',
            'products' => [
                ['Abaca Wall Decor', 'Dekorasyong Abaka', 'Dekorasyon nga Abaka', 'woven', 450, 12, 'Hand-woven abaca wall hanging in natural brown tones.', 'seed/abaca.jpg'],
                ['Abaca Coin Purse', 'Pitaka na Abaka', 'Pitaka nga Abaka', 'woven', 120, 30, 'Small abaca purse with a zipper, for coins and cards.'],
                ['Abaca Slippers', 'Tsinelas na Abaka', 'Tsinelas nga Abaka', 'woven', 220, 20, 'Indoor slippers with a braided abaca sole.', 'seed/demo-abaca-slippers.jpg'],
                ['Abaca Hanging Planter', 'Sabitan ng Halaman', 'Sabitanan sa Tanom', 'woven', 180, 18, 'Macramé-style abaca plant hanger, fits a 6-inch pot.', 'seed/demo-abaca-hanging-planter.jpg'],
                ['Abaca Table Runner', 'Table Runner na Abaka', 'Table Runner nga Abaka', 'woven', 320, 12, 'Long woven abaca runner, 30 x 180 cm.'],
            ],
        ],
        [
            'email' => 'hinapoyan.kakanin@smartmarket.ph', 'owner' => 'Milagros Ruiz', 'business' => 'Hinapoyan Kakanin',
            'municipality' => 'Carmen', 'barangay' => 'Hinapoyan', 'purok' => 'Purok 3',
            'bio' => 'Rice cakes from upland glutinous rice, cooked over firewood.',
            'products' => [
                ['Suman Malagkit (bundle of 5)', 'Suman', 'Suman', 'delicacies', 55, 40, 'Sticky rice in banana leaves, perfect with ripe mango.', 'seed/suman.jpg'],
                ['Puto Maya (5 pcs)', 'Puto Maya', 'Puto Maya', 'delicacies', 60, 30, 'Steamed purple sticky rice with ginger and coconut milk.', 'seed/demo-puto-maya.jpg'],
                ['Tupig (10 pcs)', 'Tupig', 'Tupig', 'delicacies', 80, 30, 'Grilled glutinous rice and coconut wrapped in banana leaf.', 'seed/demo-tupig.jpg'],
                ['Espasol (pack of 10)', 'Espasol', 'Espasol', 'delicacies', 75, 30, 'Soft rice-flour logs cooked in coconut milk and dusted with toasted flour.', 'seed/demo-espasol.jpg'],
                ['Pichi-Pichi (box of 12)', 'Pichi-Pichi', 'Pichi-Pichi', 'delicacies', 90, 25, 'Chewy cassava cubes rolled in grated coconut.', 'seed/demo-pichi-pichi.jpg'],
            ],
        ],
        [
            'email' => 'esperanza.rattan@smartmarket.ph', 'owner' => 'Benjie Ortega', 'business' => 'Esperanza Rattan Works',
            'municipality' => 'Carmen', 'barangay' => 'Esperanza', 'purok' => 'Purok 2',
            'bio' => 'Rattan pieces for the home, bent and woven in our backyard shop.',
            'products' => [
                ['Rattan Stool', 'Bangkito na Yantok', 'Bangkito nga Uway', 'handicrafts', 650, 8, 'Low rattan stool, strong enough for daily use.'],
                ['Rattan Laundry Basket', 'Basket na Labahan', 'Basket sa Labhonon', 'handicrafts', 480, 10, 'Tall rattan hamper with handles.', 'seed/demo-rattan-laundry-basket.jpg'],
                ['Rattan Mirror Frame', 'Frame ng Salamin', 'Frame sa Salamin', 'handicrafts', 520, 8, 'Round sunburst rattan frame with a 30 cm mirror.', 'seed/demo-rattan-mirror-frame.jpg'],
                ['Rattan Magazine Rack', 'Lalagyan ng Magasin', 'Butanganan sa Magasin', 'handicrafts', 380, 10, 'Freestanding rattan rack for magazines and newspapers.'],
                ['Rattan Table Lamp', 'Lampara na Yantok', 'Lampara nga Uway', 'handicrafts', 590, 8, 'Woven rattan table lamp with a warm, patterned glow.', 'seed/demo-rattan-table-lamp.jpg'],
            ],
        ],
        [
            'email' => 'santacruz.pasalubong@smartmarket.ph', 'owner' => 'Analyn Torralba', 'business' => 'Santa Cruz Pasalubong',
            'municipality' => 'Carmen', 'barangay' => 'Santa Cruz', 'purok' => 'Purok 4',
            'bio' => 'Sweet treats and jams to take home from Carmen.',
            'products' => [
                ['Ube Jam (300g jar)', 'Ube Jam', 'Ube Jam', 'delicacies', 150, 25, 'Spreadable purple-yam jam for bread and desserts.', 'seed/demo-ube-jam.jpg'],
                ['Peanut Kisses (pack of 30)', 'Peanut Kisses', 'Peanut Kisses', 'delicacies', 85, 35, 'Bite-size peanut meringue cookies.'],
                ['Tamarind Candy (pack of 20)', 'Kendi na Sampalok', 'Kendi nga Sambag', 'delicacies', 70, 40, 'Sweet-sour sampalok balls rolled in sugar.', 'seed/demo-tamarind-candy.jpg'],
                ['Mango Tarts (box of 6)', 'Mango Tart', 'Mango Tart', 'delicacies', 140, 20, 'Buttery tart shells with a sweet mango filling.', 'seed/demo-mango-tarts.jpg'],
                ['Coconut Macapuno Balls (pack)', 'Macapuno Balls', 'Macapuno Balls', 'delicacies', 120, 25, 'Soft macapuno coconut sweets in sugar coating.'],
            ],
        ],

        // ── Lanuza ──────────────────────────────────────────────────────
        [
            'email' => 'sibahay.crafts@smartmarket.ph', 'owner' => 'Kristine Lumanog', 'business' => 'Sibahay Crafts & Souvenirs',
            'municipality' => 'Lanuza', 'barangay' => 'Sibahay', 'purok' => 'Purok 2',
            'bio' => 'Surf-town souvenirs and handmade gifts from Lanuza.',
            'products' => [
                ['Mini Surfboard Wall Decor', 'Dekorasyong Surfboard', 'Dekorasyon nga Surfboard', 'handicrafts', 350, 15, 'Hand-painted wooden surfboard, 40 cm — a Lanuza surf-town keepsake.'],
                ['Wooden Keychain (set of 3)', 'Keychain na Kahoy', 'Keychain nga Kahoy', 'handicrafts', 99, 60, 'Laser-engraved Lanuza keychains, perfect as pasalubong.'],
                ['Painted Coconut Shell Bowl', 'Pinintang Bao', 'Gipintalan nga Bagol', 'handicrafts', 160, 25, 'Coconut-shell bowl hand-painted with waves and fish.'],
                ['Driftwood Surfer Figure', 'Surfer na Kahoy', 'Surfer nga Kahoy', 'handicrafts', 280, 12, 'Small surfer carved from driftwood, on a stand.'],
                ['Shell Wind Chime', 'Kampanilya na Kabibe', 'Kampanilya nga Kinhason', 'handicrafts', 200, 20, 'Capiz and seashell chime strung on driftwood.', 'seed/demo-shell-wind-chime.jpg'],
            ],
        ],
        [
            'email' => 'lanuza.bakery@smartmarket.ph', 'owner' => 'Marivic Espinosa', 'business' => 'Surf Town Bakery',
            'municipality' => 'Lanuza', 'barangay' => 'Zone I (Pob.)', 'purok' => 'Purok 1',
            'bio' => 'Breads and cookies for surfers and locals, baked before sunrise.',
            'products' => [
                ['Coconut Macaroons (box of 12)', 'Macaroons', 'Macaroons', 'delicacies', 120, 30, 'Chewy coconut macaroons in paper cups.', 'seed/demo-coconut-macaroons.jpg'],
                ['Mamon Tostado (pack of 10)', 'Mamon Tostado', 'Mamon Tostado', 'delicacies', 95, 30, 'Twice-baked crunchy sponge cake toasts.', 'seed/demo-mamon-tostado.jpg'],
                ['Banana Bread (loaf)', 'Banana Bread', 'Banana Bread', 'delicacies', 160, 15, 'Moist loaf made with ripe lakatan bananas.', 'seed/demo-banana-bread.jpg'],
                ['Silvanas (box of 6)', 'Silvanas', 'Silvanas', 'delicacies', 180, 15, 'Cashew meringue wafers with buttercream, kept chilled.', 'seed/demo-silvanas.jpg'],
                ['Broas Ladyfingers (pack)', 'Broas', 'Broas', 'delicacies', 85, 30, 'Light, crisp ladyfinger biscuits — great with coffee.'],
            ],
        ],
        [
            'email' => 'bocawe.bamboo@smartmarket.ph', 'owner' => 'Rodel Gemina', 'business' => 'Bocawe Bamboo & Rattan',
            'municipality' => 'Lanuza', 'barangay' => 'Bocawe', 'purok' => 'Purok 3',
            'bio' => 'Everyday bamboo goods that replace plastic.',
            'products' => [
                ['Bamboo Straw Set (10 pcs)', 'Straw na Kawayan', 'Straw nga Kawayan', 'bamboo', 110, 40, 'Reusable bamboo straws with a cleaning brush.'],
                ['Bamboo Phone Stand', 'Patungan ng Cellphone', 'Butanganan sa Cellphone', 'bamboo', 130, 30, 'Simple slotted stand that also amplifies the speaker.'],
                ['Bamboo Lantern', 'Parol na Kawayan', 'Parol nga Kawayan', 'bamboo', 380, 10, 'Bamboo-frame lantern with capiz panels.', 'seed/demo-bamboo-lantern.jpg'],
                ['Bamboo Hanging Planter', 'Paso na Kawayan', 'Paso nga Kawayan', 'bamboo', 150, 20, 'Hanging bamboo-section planter with rope.'],
                ['Bamboo Soap Dish', 'Sabunan na Kawayan', 'Sabunan nga Kawayan', 'bamboo', 60, 50, 'Slatted soap dish that lets soap dry quickly.'],
            ],
        ],
        [
            'email' => 'nurcia.delicacies@smartmarket.ph', 'owner' => 'Rosario Pantilo', 'business' => 'Nurcia Native Delicacies',
            'municipality' => 'Lanuza', 'barangay' => 'Nurcia', 'purok' => 'Purok 2',
            'bio' => 'Cassava and banana delicacies from our upland farm.',
            'products' => [
                ['Cassava Bibingka (tray)', 'Bibingkang Kamoteng-kahoy', 'Bibingka nga Balanghoy', 'delicacies', 180, 15, 'Baked grated cassava with coconut milk, slightly chewy.'],
                ['Linupak na Saging (pack)', 'Linupak', 'Linupak', 'delicacies', 70, 25, 'Mashed boiled saba with grated coconut and sugar.', 'seed/demo-linupak-na-saging.jpg'],
                ['Kutsinta (12 pcs)', 'Kutsinta', 'Kutsinta', 'delicacies', 80, 30, 'Chewy brown rice cakes served with grated coconut.', 'seed/demo-kutsinta.jpg'],
                ['Ginataang Bilo-Bilo (cup)', 'Ginataang Bilo-Bilo', 'Binignit', 'delicacies', 60, 20, 'Sticky rice balls, saba and sweet potato in coconut milk.', 'seed/demo-ginataang-bilo-bilo.jpg'],
                ['Banana Turon (pack of 5)', 'Turon', 'Turon', 'delicacies', 75, 25, 'Saba and langka in crisp spring-roll wrappers with caramel.', 'seed/demo-banana-turon.jpg'],
            ],
        ],
        [
            'email' => 'habag.weaving@smartmarket.ph', 'owner' => 'Liza Mondejar', 'business' => 'Habag Weaving Circle',
            'municipality' => 'Lanuza', 'barangay' => 'Habag', 'purok' => 'Purok 4',
            'bio' => 'Mothers of Habag weaving small gifts and home pieces.',
            'products' => [
                ['Pandan Coin Purse', 'Pitaka na Pandan', 'Pitaka nga Pandan', 'woven', 100, 35, 'Colourful pandan purse with zipper.'],
                ['Nito Bracelet', 'Pulseras na Nito', 'Pulseras nga Nito', 'handicrafts', 80, 50, 'Fine woven nito vine bracelet, adjustable.', 'seed/demo-nito-bracelet.jpg'],
                ['Banig Table Runner', 'Table Runner na Banig', 'Table Runner nga Banig', 'woven', 260, 15, 'Patterned pandan banig runner, 30 x 150 cm.', 'seed/demo-banig-table-runner.jpg'],
                ['Buri Storage Box', 'Kahon na Buri', 'Kahon nga Buri', 'woven', 220, 15, 'Square woven box with lid for small items.', 'seed/demo-buri-storage-box.jpg'],
                ['Woven Laptop Sleeve', 'Lalagyan ng Laptop', 'Butanganan sa Laptop', 'woven', 480, 8, 'Padded sleeve with a woven pandan cover, fits 14-inch laptops.', 'seed/demo-woven-laptop-sleeve.jpg'],
            ],
        ],
    ];
}
