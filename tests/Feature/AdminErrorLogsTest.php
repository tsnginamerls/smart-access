<?php

namespace Tests\Feature;

use App\Livewire\AdminErrorLogs;
use App\Models\User;
use App\Services\LogViewerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

/** Admin → Error Logs reads storage/logs/laravel.log; it must survive an empty file. */
class AdminErrorLogsTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // A throwaway storage folder, so the real laravel.log is never touched.
        $this->storage = sys_get_temp_dir() . '/sm-logs-' . uniqid();
        File::ensureDirectoryExists($this->storage . '/logs');
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_the_page_opens_after_the_log_was_cleared(): void
    {
        file_put_contents($this->storage . '/logs/laravel.log', '');

        $this->assertSame([], LogViewerService::entries());
        $this->actingAs($this->admin())->get(route('admin.error-logs'))->assertOk();
    }

    public function test_entries_are_listed_newest_first_and_clear_empties_the_log(): void
    {
        file_put_contents($this->storage . '/logs/laravel.log', implode("\n", [
            '[2026-10-18 09:00:00] production.ERROR: First problem',
            '#0 stack line',
            '[2026-10-18 09:05:00] production.WARNING: Second problem',
        ]) . "\n");

        $entries = LogViewerService::entries();
        $this->assertSame(['Second problem', 'First problem'], array_column($entries, 'message'));
        $this->assertSame('#0 stack line', $entries[1]['trace']);

        Livewire::actingAs($this->admin())->test(AdminErrorLogs::class)
            ->assertSee('Second problem')
            ->call('clearLog')
            ->assertDontSee('Second problem');

        $this->assertSame(0, LogViewerService::sizeBytes());
        $this->actingAs($this->admin())->get(route('admin.error-logs'))->assertOk();
    }
}
