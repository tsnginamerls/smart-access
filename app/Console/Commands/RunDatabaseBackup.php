<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

/**
 * Nightly automatic backup (scheduled in routes/console.php): the same file
 * Admin → Backups → "Create Backup Now" makes, then only the newest --keep
 * backups are kept so the private disk doesn't fill up.
 */
class RunDatabaseBackup extends Command
{
    protected $signature = 'backup:run {--keep=7 : How many of the newest backups to keep}';
    protected $description = 'Create a database backup and delete all but the newest ones';

    public function handle(DatabaseBackupService $backups): int
    {
        $filename = $backups->create();
        $removed = $backups->prune(max(1, (int) $this->option('keep')));

        AuditService::log('backup.created', "Automatic database backup: {$filename}" . ($removed ? " ({$removed} old backup(s) removed)" : ''));
        $this->info("Backup created: {$filename}; {$removed} old backup(s) removed.");

        return self::SUCCESS;
    }
}
