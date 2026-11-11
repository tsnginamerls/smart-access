<?php

namespace Database\Seeders;

use App\Models\AccountDuplicateFlag;
use App\Models\AccountSanction;
use App\Models\Category;
use App\Models\CommissionRate;
use App\Models\CommissionSettlement;
use App\Models\HarvestCalendar;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerTerms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sample data for the panel re-demonstration (second panel revision, item 14)
 * — one record for every new feature, so each can be shown without setting
 * it up live:
 *
 *   - a demo rider (rider@smartmarket.ph) next to the admin/seller/buyer demos;
 *   - a SUSPENDED seller (suspension until next week, reason + violation);
 *   - a seller NEAR the negative-review limit (2 of 3 unresolved negative
 *     reviews, from completed orders) with a few positive ones;
 *   - COMMISSION history: two dated rate changes for a demo seller,
 *     completed orders with the commission on them, and a settlement;
 *   - a DUPLICATE-flagged registration (same name and town as a demo buyer);
 *   - harvest months for products made from seasonal crops (ube, mango,
 *     tamarind, wild honey).
 *
 * Every row is written directly — no notifier runs, so seeding never sends
 * an email or SMS. Accounts use @smartmarket.ph addresses and the
 * unassigned 0900 phone prefix. Like MunicipalSellersSeeder, new accounts
 * get DEMO_SELLER_PASSWORD when it is set, otherwise one random password
 * that is printed once. Safe to run again (looked up by email/name).
 *
 *   php artisan db:seed --class=PanelDemoSeeder --force
 */
class PanelDemoSeeder extends Seeder
{
    private string $password;

    private ?string $hash = null;

    private int $created = 0;

    public function run(): void
    {
        $this->password = env('DEMO_SELLER_PASSWORD') ?: 'Demo-' . Str::random(6) . '-' . random_int(10, 99);
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        $buyer = User::where('email', 'buyer@smartmarket.ph')->first() ?? User::where('role', 'buyer')->orderBy('id')->first();
        $categories = Category::pluck('id', 'slug');
        if (! $admin || ! $buyer || $categories->isEmpty()) {
            $this->command?->warn('PanelDemoSeeder needs the admin, the demo buyer and the categories — run the full db:seed first.');

            return;
        }

        $this->rider($admin);
        $this->suspendedSeller($admin, $categories);
        $this->sellerNearLimit($admin, $buyer, $categories);
        $this->commissionHistory($admin, $buyer);
        $this->duplicateRegistration($buyer);
        $this->harvestMonths();

        if ($this->created > 0 && ! env('DEMO_SELLER_PASSWORD')) {
            $this->command?->warn("Created {$this->created} panel-demo account(s). Their shared password is: {$this->password}");
            $this->command?->warn('Write it down now — it is not stored anywhere else. (Or set DEMO_SELLER_PASSWORD before seeding.)');
        }
    }

    /** A user by email, created once (never resurrects a removed demo account). */
    private function account(string $email, array $attributes): ?User
    {
        $user = User::withTrashed()->where('email', $email)->first();
        if ($user?->trashed()) {
            return null;
        }
        if ($user) {
            return $user;
        }

        $user = new User();
        $user->forceFill($attributes + [
            'email' => $email,
            'password' => $this->hash ??= Hash::make($this->password),
            'id_verification_status' => 'verified',
            'id_verified_at' => now(),
            'liveness_status' => 'passed',
            'face_match_status' => 'match',
            'face_match_score' => 88,
            'face_match_source' => 'registration',
        ])->save();
        $this->created++;

        return $user;
    }

    private function freePhone(int $n): string
    {
        do {
            $phone = sprintf('0900000%04d', 900 + $n++);
        } while (User::withTrashed()->where('phone', $phone)->exists());

        return $phone;
    }

    private function seller(User $user, array $attributes, ?User $admin): Seller
    {
        $seller = Seller::firstOrNew(['user_id' => $user->id]);
        $seller->forceFill($attributes + [
            'lgu_verified' => true,
            'verified_by' => $seller->verified_by ?? $admin?->id,
            'verified_at' => $seller->verified_at ?? now(),
            'capacity_status' => 'available',
            'dti_cert_path' => 'demo/dti.jpg',
            'sanitary_permit_path' => 'demo/sanitary.jpg',
            'barangay_clearance_path' => 'demo/barangay.jpg',
            'dti_cert_expires_at' => now()->addYears(4)->toDateString(),
            'sanitary_permit_expires_at' => now()->addDays(20)->toDateString(), // expiring soon → flagged in Inventory
            'barangay_clearance_expires_at' => now()->addMonths(5)->toDateString(),
        ])->save();

        return $seller;
    }

    private function product(Seller $seller, $categories, string $en, string $bsy, string $category, float $price, int $stock, string $description): Product
    {
        $product = Product::firstOrNew(['seller_id' => $seller->id, 'name_en' => $en]);
        if (! $product->exists) {
            $product->stock = $stock;
        }
        $product->forceFill([
            'category_id' => $categories[$category] ?? $categories->first(),
            'name_fil' => $bsy,
            'name_bisaya' => $bsy,
            'description_en' => $description,
            'price' => $price,
            'min_order' => 1,
            'max_order' => 20,
            'active' => true,
            'seasonal' => false,
            'listing_status' => 'approved',
        ])->save();

        return $product;
    }

    /** A completed pickup order for one product (commission is copied on by OrderItem::creating). */
    private function completedOrder(User $buyer, Product $product, int $qty, \DateTimeInterface $completedAt): Order
    {
        $total = (float) $product->price * $qty;
        $order = new Order();
        $order->forceFill([
            'buyer_id' => $buyer->id,
            'status' => 'completed',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'fulfillment_method' => 'pickup',
            'subtotal' => $total,
            'total' => $total,
            'confirmed_at' => $completedAt,
            'completed_at' => $completedAt,
            'created_at' => $completedAt,
            'updated_at' => $completedAt,
        ])->save();

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $product->seller_id,
            'qty' => $qty,
            'unit_price' => $product->price,
            'subtotal' => $total,
            'seller_status' => 'ready',
        ]);

        return $order;
    }

    // ── Rider ─────────────────────────────────────────────────────────

    private function rider(User $admin): void
    {
        $rider = $this->account('rider@smartmarket.ph', [
            'name' => 'Ramil Dacula',
            'phone' => $this->freePhone(1),
            'role' => 'buyer',
            'municipality' => 'Carrascal',
            'barangay' => 'Gamuton',
            'vehicle_type' => 'motorcycle',
        ]);
        $rider?->forceFill(['is_rider' => true, 'rider_status' => $rider->rider_status ?? 'offline', 'rider_guidelines_accepted_at' => $rider->rider_guidelines_accepted_at ?? now()])->save();
    }

    // ── Suspended seller ──────────────────────────────────────────────

    private function suspendedSeller(User $admin, $categories): void
    {
        $user = $this->account('nonoy.suspended@smartmarket.ph', [
            'name' => 'Nonoy Ebarle',
            'phone' => $this->freePhone(2),
            'role' => 'seller',
            'municipality' => 'Madrid',
            'barangay' => 'Quirino',
            'terms_accepted_at' => now()->subMonth(),
            'terms_version' => SellerTerms::version(),
        ]);
        if (! $user) {
            return;
        }
        $seller = $this->seller($user, ['business_name' => "Nonoy's Dried Fish", 'bio' => 'Sun-dried fish from Lanuza Bay.', 'municipality' => 'Madrid', 'barangay' => 'Quirino'], $admin);
        $this->product($seller, $categories, 'Dried Danggit (250g)', 'Uga nga Danggit', 'delicacies', 220, 20, 'Split and sun-dried rabbitfish, lightly salted.');

        if (! AccountSanction::where('user_id', $user->id)->where('action', 'suspend')->exists()) {
            $reason = 'Sold spoiled dried fish to two buyers and refused to replace them (demo record).';
            $user->forceFill([
                'account_status' => 'suspended',
                'suspended_until' => now()->addDays(7),
                'account_status_reason' => $reason,
                'account_status_changed_at' => now(),
            ])->save();
            (new AccountSanction())->forceFill(['user_id' => $user->id, 'action' => 'warning', 'violation' => 'product_quality', 'reason' => 'First complaint about spoiled dried fish (demo record).', 'admin_id' => $admin->id, 'automatic' => false, 'created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)])->save();
            AccountSanction::create(['user_id' => $user->id, 'action' => 'suspend', 'violation' => 'product_quality', 'reason' => $reason, 'until' => now()->addDays(7), 'admin_id' => $admin->id, 'automatic' => false]);
        }
    }

    // ── Seller near the negative-review limit ─────────────────────────

    private function sellerNearLimit(User $admin, User $buyer, $categories): void
    {
        $user = $this->account('inday.reputation@smartmarket.ph', [
            'name' => 'Inday Montero',
            'phone' => $this->freePhone(3),
            'role' => 'seller',
            'municipality' => 'Cantilan',
            'barangay' => 'Magosilom',
            'terms_accepted_at' => now()->subMonth(),
            'terms_version' => SellerTerms::version(),
        ]);
        if (! $user) {
            return;
        }
        $seller = $this->seller($user, ['business_name' => "Inday's Kakanin", 'bio' => 'Native rice cakes made every morning.', 'municipality' => 'Cantilan', 'barangay' => 'Magosilom'], $admin);
        $suman = $this->product($seller, $categories, 'Suman sa Lihiya (bundle of 5)', 'Suman sa Lihiya', 'delicacies', 75, 40, 'Sticky rice cooked in lye water, wrapped in banana leaves. Best with muscovado.');
        $bibingka = $this->product($seller, $categories, 'Bibingka Malagkit (tray)', 'Bibingka nga Pilit', 'delicacies', 160, 15, 'Baked sticky rice with coconut caramel topping.');

        if (Review::whereIn('product_id', [$suman->id, $bibingka->id])->exists()) {
            return;
        }

        // Oldest first: one good, two bad (2 of 3 strikes), then three good ones —
        // 3 of 5 toward clearing a strike. Written without events: nothing is sent.
        $reviews = [
            [$suman, 5, 'Lami kaayo, presko pa!', 40],
            [$bibingka, 1, 'Dili na presko, aslom na ang lami.', 30],
            [$suman, 2, 'Gamay ra kaayo ang suman para sa presyo.', 22],
            [$suman, 4, 'Okay ra, maayo ang pagkaputos.', 15],
            [$bibingka, 5, 'Bag-o ug init pa pag-abot. Salamat!', 9],
            [$suman, 5, 'Mao ni ang suman nga nakat-onan nako sa akong lola.', 4],
        ];
        // Orders first (their creating events set the order number and commission),
        // then the reviews with events off — withoutEvents() silences every model.
        $orders = [];
        foreach ($reviews as $i => [$product, , , $daysAgo]) {
            $orders[$i] = $this->completedOrder($buyer, $product, 1, now()->subDays($daysAgo + 1));
        }
        Review::withoutEvents(function () use ($reviews, $orders, $buyer) {
            foreach ($reviews as $i => [$product, $rating, $body, $daysAgo]) {
                $review = new Review(['product_id' => $product->id, 'user_id' => $buyer->id, 'order_id' => $orders[$i]->id, 'rating' => $rating, 'body' => $body, 'approved' => true]);
                $review->created_at = $review->updated_at = now()->subDays($daysAgo);
                $review->save();
            }
        });
    }

    // ── Commission history ────────────────────────────────────────────

    private function commissionHistory(User $admin, User $buyer): void
    {
        $seller = Seller::whereHas('user', fn ($q) => $q->where('email', 'seller@smartmarket.ph'))->first();
        if (! $seller || CommissionRate::where('scope', 'seller')->where('seller_id', $seller->id)->exists()) {
            return;
        }

        $old = CommissionRate::create(['scope' => 'seller', 'seller_id' => $seller->id, 'rate' => 5, 'effective_from' => now()->subDays(40)->toDateString(), 'note' => 'Standard rate for new sellers (demo record)', 'created_by' => $admin->id]);
        $old->forceFill(['created_at' => now()->subDays(41)])->save();

        $product = Product::where('seller_id', $seller->id)->where('active', true)->orderBy('id')->first();
        if ($product) {
            foreach ([[2, 32], [1, 25]] as [$qty, $daysAgo]) {
                $this->completedOrder($buyer, $product, $qty, now()->subDays($daysAgo))->items()->update(['commission_rate' => 5, 'commission_amount' => round($product->price * $qty * 0.05, 2)]);
            }
        }

        $new = CommissionRate::create(['scope' => 'seller', 'seller_id' => $seller->id, 'rate' => 3, 'effective_from' => now()->subDays(20)->toDateString(), 'note' => 'LGU support for women-led cooperatives — Resolution No. 7 (demo record)', 'created_by' => $admin->id]);
        $new->forceFill(['created_at' => now()->subDays(21)])->save();

        if ($product) {
            foreach ([[3, 12], [1, 3]] as [$qty, $daysAgo]) {
                $this->completedOrder($buyer, $product, $qty, now()->subDays($daysAgo))->items()->update(['commission_rate' => 3, 'commission_amount' => round($product->price * $qty * 0.03, 2)]);
            }
        }
        $seller->forceFill(['commission_rate' => 3])->save();

        CommissionSettlement::create(['seller_id' => $seller->id, 'amount' => round(($product?->price ?? 100) * 3 * 0.05, 2), 'method' => 'gcash', 'reference' => 'DEMO-0001', 'notes' => 'Commission for last month (demo record)', 'settled_on' => now()->subDays(18)->toDateString(), 'recorded_by' => $admin->id]);
    }

    // ── Duplicate-flagged registration ────────────────────────────────

    private function duplicateRegistration(User $buyer): void
    {
        $town = $buyer->municipality ?: 'Carrascal';
        $user = $this->account('duplicate.buyer@smartmarket.ph', [
            'name' => $buyer->name,
            'phone' => $this->freePhone(4),
            'role' => 'buyer',
            'municipality' => $town,
        ]);
        if (! $user) {
            return;
        }
        $user->forceFill(['id_verification_status' => 'pending', 'id_verified_at' => null, 'id_type' => 'national_id', 'id_number' => '9999-0000-1111-2222'])->save();
        if ($buyer->municipality !== $town) {
            $buyer->forceFill(['municipality' => $town])->save();
        }

        AccountDuplicateFlag::firstOrCreate(
            ['user_id' => $user->id, 'matched_user_id' => $buyer->id, 'reason' => 'same_name_town'],
            ['detail' => "Same name ({$buyer->name}) and town ({$town}) — demo record"]
        );
    }

    // ── Harvest months for products made from seasonal crops ──────────

    private function harvestMonths(): void
    {
        $seasons = [
            // product name (English) => [in season, limited]
            'Ube Halaya (350g jar)' => [[11, 12, 1], [10, 2]],
            'Ube Jam (300g jar)' => [[11, 12, 1], [10, 2]],
            'Ube Hopia (box of 6)' => [[11, 12, 1], [10, 2]],
            'Ube Piaya (pack of 10)' => [[11, 12, 1], [10, 2]],
            'Mango Tarts (box of 6)' => [[4, 5], [3, 6]],
            'Tamarind Candy (pack of 20)' => [[1, 2, 3], [12, 4]],
            'Wild Forest Honey' => [[3, 4, 5], [2, 6]],
        ];

        foreach ($seasons as $name => [$inSeason, $limited]) {
            Product::where('name_en', $name)->pluck('id')->each(function ($productId) use ($inSeason, $limited) {
                foreach ($inSeason as $month) {
                    HarvestCalendar::firstOrCreate(['product_id' => $productId, 'month' => $month], ['availability' => 'in_season']);
                }
                foreach ($limited as $month) {
                    HarvestCalendar::firstOrCreate(['product_id' => $productId, 'month' => $month], ['availability' => 'limited']);
                }
            });
        }
    }
}
