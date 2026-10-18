<?php

namespace App\Livewire;

use App\Services\AuditService;
use App\Services\DatabaseBackupService;
use Livewire\Component;

class AdminBackups extends Component
{
    /** Must match the --keep of the nightly backup:run in routes/console.php. */
    public const KEEP_AUTOMATIC = 7;

    public function createBackup(): void
    {
        $filename = app(DatabaseBackupService::class)->create();

        AuditService::log('backup.created', "Admin created a database backup: {$filename}");

        $this->dispatch('toast', message: "Backup created: {$filename}", type: 'success');
    }

    public function deleteBackup(string $filename): void
    {
        app(DatabaseBackupService::class)->delete($filename);

        AuditService::log('backup.deleted', "Admin deleted a database backup: {$filename}");

        $this->dispatch('toast', message: 'Backup deleted.', type: 'warning');
    }

    public function render()
    {
        $service = app(DatabaseBackupService::class);

        return view('livewire.admin-backups', [
            'backups'    => $service->list(),
            'diskLabel'  => config('filesystems.private_disk'),
            'persistent' => $service->storageIsPersistent(),
            'keep'       => self::KEEP_AUTOMATIC,
        ]);
    }
}
