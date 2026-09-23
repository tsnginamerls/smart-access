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
}
