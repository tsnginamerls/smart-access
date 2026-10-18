<?php

namespace Tests\Feature;

use App\Livewire\AdminBackups;
use App\Models\Category;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBackupsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_admin_can_create_a_backup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)->test(AdminBackups::class)->call('createBackup');

        $files = app(DatabaseBackupService::class)->list();
        $this->assertCount(1, $files);
        $this->assertStringStartsWith('smart-market-', $files->first()['filename']);
    }

    public function test_the_backup_contains_real_row_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Category::create(['name_en' => 'Backup Test Category', 'slug' => 'backup-test-category', 'active' => true]);

        $filename = app(DatabaseBackupService::class)->create();

        $disk = app(DatabaseBackupService::class)->disk();
        $content = $disk->get('backups/' . $filename);

        $this->assertStringContainsString('INSERT INTO "categories"', $content);
        $this->assertStringContainsString('Backup Test Category', $content);
        $this->assertStringContainsString('INSERT INTO "users"', $content);
    }

    public function test_the_backup_excludes_session_and_queue_tables(): void
    {
        $filename = app(DatabaseBackupService::class)->create();

        $disk = app(DatabaseBackupService::class)->disk();
        $content = $disk->get('backups/' . $filename);

        $this->assertStringNotContainsString('INSERT INTO "sessions"', $content);
        $this->assertStringNotContainsString('INSERT INTO "cache"', $content);
        $this->assertStringNotContainsString('INSERT INTO "jobs"', $content);
        $this->assertStringNotContainsString('INSERT INTO "migrations"', $content);
    }

    public function test_admin_can_delete_a_backup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $filename = app(DatabaseBackupService::class)->create();

        Livewire::actingAs($admin)->test(AdminBackups::class)->call('deleteBackup', $filename);

        $this->assertCount(0, app(DatabaseBackupService::class)->list());
    }

    public function test_admin_can_download_a_backup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $filename = app(DatabaseBackupService::class)->create();

        $response = $this->actingAs($admin)->get(route('admin.backups.download', $filename));

        $response->assertOk();
    }

    public function test_downloading_a_nonexistent_backup_404s(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.backups.download', 'does-not-exist.sql'));

        $response->assertNotFound();
    }

    public function test_creating_a_backup_logs_an_audit_entry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)->test(AdminBackups::class)->call('createBackup');

        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.created', 'user_id' => $admin->id]);
    }

    public function test_a_non_admin_cannot_reach_the_backups_page(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $this->actingAs($seller)->get('/admin/backups')->assertForbidden();
    }

    public function test_a_non_admin_cannot_download_a_backup(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $filename = app(DatabaseBackupService::class)->create();

        $this->actingAs($seller)->get(route('admin.backups.download', $filename))->assertForbidden();
    }

    public function test_download_path_cannot_traverse_outside_the_backups_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // basename() inside pathFor() must neutralize any traversal attempt.
        $response = $this->actingAs($admin)->get(route('admin.backups.download', '..%2F..%2F.env'));

        $response->assertNotFound();
    }

    public function test_the_lost_on_restart_warning_only_shows_when_storage_is_not_persistent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->app['env'] = 'production';
        config(['filesystems.private_disk' => 'local', 'filesystems.local_is_persistent' => false, 'filesystems.railway_volume_path' => null]);

        Livewire::actingAs($admin)->test(AdminBackups::class)
            ->assertSee('will be lost on the next restart')
            ->assertDontSee('Backups are kept safely');

        // Railway volume mounted over storage/app (what docs/deploy-railway.md sets up).
        config(['filesystems.railway_volume_path' => storage_path('app')]);
        Livewire::actingAs($admin)->test(AdminBackups::class)
            ->assertDontSee('will be lost on the next restart')
            ->assertSee('Backups are kept safely');

        // A volume somewhere else doesn't protect storage/app.
        config(['filesystems.railway_volume_path' => '/data']);
        $this->assertFalse(app(DatabaseBackupService::class)->storageIsPersistent());

        config(['filesystems.railway_volume_path' => null, 'filesystems.local_is_persistent' => true]);
        $this->assertTrue(app(DatabaseBackupService::class)->storageIsPersistent());
    }

    public function test_the_nightly_backup_creates_one_and_keeps_only_the_newest(): void
    {
        $disk = Storage::disk('local');
        foreach (range(1, 8) as $day) {
            $path = sprintf('backups/smart-market-2026-10-%02d_020000.sql', $day);
            $disk->put($path, '-- old');
            touch($disk->path($path), now()->subDays(20 - $day)->getTimestamp());
        }

        $this->artisan('backup:run', ['--keep' => 7])->assertSuccessful();

        $left = app(DatabaseBackupService::class)->list()->pluck('filename');
        $this->assertCount(7, $left);
        $this->assertStringStartsWith('smart-market-' . now()->format('Y-m-d'), $left->first(), 'the new backup is kept');
        $this->assertNotContains('smart-market-2026-10-01_020000.sql', $left->all());
        $this->assertNotContains('smart-market-2026-10-02_020000.sql', $left->all());
    }
}
