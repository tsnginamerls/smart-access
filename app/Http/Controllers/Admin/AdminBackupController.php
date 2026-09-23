<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBackupService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a database backup file. Admin-only (the whole /admin route group
 * requires role:admin) — same private-disk pattern as AdminDocumentController.
 */
class AdminBackupController extends Controller
{
    public function download(string $filename, DatabaseBackupService $backups): StreamedResponse
    {
        $path = $backups->pathFor($filename);
        $disk = $backups->disk();

        abort_unless($disk->exists($path), 404);

        return $disk->download($path);
    }
}
