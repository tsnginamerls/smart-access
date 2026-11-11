<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Finds placeholder and test data on a live database (second panel
 * revision, item 13: "remove all test data and lorem ipsum from the live
 * site"): products whose name or description looks like a test (lorem
 * ipsum, "test", "sample", "asdf", ₱1 prices…) and the two test seller
 * accounts older versions of UserSeeder created.
 *
 * Read-only by default — it only lists what it found. With --apply it hides
 * the listed products from the storefront (active = false, nothing deleted)
 * and removes the old seeded test accounts that have no orders (soft delete
 * — an admin can restore them on Account Actions). Every change is
 * audit-logged. Always look at the list before using --apply.
 *
 *   php artisan catalog:find-test-data
 *   php artisan catalog:find-test-data --apply
 */
class FindTestData extends Command
{
    protected $signature = 'catalog:find-test-data {--apply : Hide the listed products and remove the old seeded test accounts}';

    protected $description = 'List (and optionally hide) placeholder/test products and the old seeded test accounts';

    /** Accounts older versions of database/seeders/UserSeeder.php created for testing. */
    public const OLD_TEST_ACCOUNTS = ['violy@gmail.com', 'jovie@gmail.com'];

    private const PATTERN = '/\b(lorem|ipsum|dolor sit|test(ing)?|sample|dummy|placeholder|asdf|qwerty|sdfg|xxx+)\b/i';

    public function handle(): int
    {
        $products = $this->suspectProducts();
        $accounts = User::whereIn('email', self::OLD_TEST_ACCOUNTS)->with('seller')->get();

        $this->info("Products that look like test data: {$products->count()}");
        if ($products->isNotEmpty()) {
            $this->table(['ID', 'Product', 'Seller', 'Price', 'Active', 'Why'], $products->map(fn ($r) => [
                $r['product']->id, mb_strimwidth($r['product']->name_en, 0, 40, '…'), $r['product']->seller?->business_name ?? '—',
                $r['product']->price, $r['product']->active ? 'yes' : 'no', $r['why'],
            ])->all());
        }

        $this->info("Old seeded test accounts: {$accounts->count()}");
        if ($accounts->isNotEmpty()) {
            $this->table(['ID', 'Name', 'Email', 'Stall', 'Orders'], $accounts->map(fn (User $u) => [
                $u->id, $u->name, $u->email, $u->seller?->business_name ?? '—', $this->orderCount($u),
            ])->all());
        }

        if (! $this->option('apply')) {
            $this->line('Nothing was changed. Check the list, then run again with --apply to hide these products and remove the test accounts without orders.');

            return self::SUCCESS;
        }

        $hidden = 0;
        foreach ($products as $row) {
            if ($row['product']->active) {
                $row['product']->forceFill(['active' => false])->save();
                AuditService::log('catalog.test_data_hidden', "Hid test/placeholder product \"{$row['product']->name_en}\" (#{$row['product']->id}): {$row['why']}", $row['product']);
                $hidden++;
            }
        }

        $removed = 0;
        foreach ($accounts as $user) {
            if ($this->orderCount($user) > 0) {
                $this->warn("Kept {$user->email}: it has orders.");
                continue;
            }
            Product::where('seller_id', $user->seller?->id)->update(['active' => false]);
            $user->delete();
            AuditService::log('catalog.test_account_removed', "Removed old seeded test account {$user->email} (#{$user->id})", $user);
            $removed++;
        }

        $this->info("Hid {$hidden} product(s); removed {$removed} test account(s).");

        return self::SUCCESS;
    }

    /** @return Collection<int, array{product: Product, why: string}> */
    private function suspectProducts(): Collection
    {
        return Product::with('seller')->get()->map(function (Product $p) {
            $why = [];
            foreach (['name_en', 'name_bisaya', 'description_en'] as $field) {
                if (preg_match(self::PATTERN, (string) $p->{$field}, $m)) {
                    $why[] = "\"{$m[0]}\" in {$field}";
                }
            }
            if ((float) $p->price <= 1) {
                $why[] = 'price ₱' . $p->price;
            }
            if (mb_strlen(trim((string) $p->description_en)) < 5) {
                $why[] = 'no real description';
            }

            return $why ? ['product' => $p, 'why' => implode('; ', $why)] : null;
        })->filter()->values();
    }

    private function orderCount(User $user): int
    {
        $sellerOrders = $user->seller ? \App\Models\OrderItem::where('seller_id', $user->seller->id)->distinct('order_id')->count('order_id') : 0;

        return $sellerOrders + Order::where('buyer_id', $user->id)->count();
    }
}
