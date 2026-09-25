<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A real, end-to-end proof that a generated backup actually restores —
 * not just that the file contains plausible-looking SQL. This was flagged
 * in a full-system audit as "needs verification": the backup script relied
 * on `SET session_replication_role = 'replica'` to bypass foreign-key
 * checking during restore, which requires Postgres superuser (or an
 * explicit grant) — a managed database's own app-level user often doesn't
 * have that, so a restore could fail on exactly the command meant to make
 * it safe. Fixed by writing tables in dependency order instead (parents
 * before the children that reference them), removing the need for that
 * privilege entirely.
 *
 * This test proves the fix actually works by loading a real backup into a
 * completely separate, freshly-migrated SQLite database with foreign key
 * enforcement ON (config/database.php's sqlite connection defaults to
 * foreign_key_constraints => true, matching how PostgreSQL behaves by
 * default) — if the insert order were wrong, this would fail with a real
 * FK-violation error, exactly like it would on Postgres.
 */
class DatabaseBackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    private string $restoreDbPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->restoreDbPath = storage_path('app/test-restore-' . uniqid() . '.sqlite');
        touch($this->restoreDbPath);

        config(['database.connections.restore_test' => [
            'driver' => 'sqlite',
            'database' => $this->restoreDbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
    }

    protected function tearDown(): void
    {
        DB::purge('restore_test');
        if (file_exists($this->restoreDbPath)) {
            unlink($this->restoreDbPath);
        }
        parent::tearDown();
    }

    public function test_a_real_backup_restores_cleanly_into_a_fresh_database_with_foreign_keys_enforced(): void
    {
        Storage::fake(config('filesystems.private_disk'));

        // Build real, FK-linked data across several tables — this is exactly
        // the shape (buyer -> seller -> product -> order -> order_item) that
        // would break under a naive, non-dependency-ordered dump.
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);
        $category = Category::create(['name_en' => 'Test Category', 'slug' => 'test-category-' . uniqid(), 'active' => true]);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => $category->id,
            'name_en' => 'Test Product', 'price' => 100, 'stock' => 10, 'active' => true,
        ]);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create(['buyer_id' => $buyer->id, 'status' => 'completed', 'subtotal' => 100, 'total' => 100]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'seller_id' => $seller->id,
            'qty' => 1, 'unit_price' => 100, 'subtotal' => 100, 'seller_status' => 'ready',
        ]);

        $filename = app(DatabaseBackupService::class)->create();
        $sql = Storage::disk(config('filesystems.private_disk'))->get('backups/' . $filename);

        $this->assertStringNotContainsString('session_replication_role', $sql, 'The backup should no longer depend on a Postgres-superuser-only command.');

        // Migrate the fresh, separate database, then load the backup into it.
        Artisan::call('migrate', ['--database' => 'restore_test', '--force' => true]);

        // Strip comment LINES first, then split into statements — splitting
        // first (by ";\n") merges the file's leading comment block into the
        // same chunk as the very first real INSERT, since comment lines
        // don't end in ";\n" themselves; checking "starts with --" on that
        // combined chunk would then wrongly discard a real statement along
        // with the comment it happened to be bundled with.
        $withoutComments = implode("\n", array_filter(
            explode("\n", $sql),
            fn ($line) => ! str_starts_with(trim($line), '--')
        ));

        $statements = array_filter(array_map('trim', explode(";\n", $withoutComments)));
        foreach ($statements as $statement) {
            if ($statement === '') {
                continue;
            }
            DB::connection('restore_test')->statement($statement);
        }

        // If we got here with no exception, every INSERT found its foreign
        // key target already present — proving the dependency ordering
        // works under real FK enforcement, not just that the file "looks"
        // right.
        $this->assertSame(2, DB::connection('restore_test')->table('users')->count());
        $this->assertSame(1, DB::connection('restore_test')->table('sellers')->count());
        $this->assertSame(1, DB::connection('restore_test')->table('products')->count());
        $this->assertSame(1, DB::connection('restore_test')->table('orders')->count());
        $this->assertSame(1, DB::connection('restore_test')->table('order_items')->count());
        $this->assertSame(
            'Test Product',
            DB::connection('restore_test')->table('products')->value('name_en')
        );
    }
}
