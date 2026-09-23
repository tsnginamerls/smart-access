<?php

namespace App\Livewire;

use App\Services\AuditService;
use App\Services\DatabaseBackupService;
use Livewire\Component;

class AdminBackups extends Component
{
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
        return view('livewire.admin-backups', [
            'backups'   => app(DatabaseBackupService::class)->list(),
            'diskLabel' => config('filesystems.private_disk'),
        ]);
    }
}
