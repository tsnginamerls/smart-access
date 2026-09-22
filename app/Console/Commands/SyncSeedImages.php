<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * The demo/seed product photos ship inside the Docker image at
 * public/images/seed/ and are referenced by ProductSeeder as
 * 'seed/<file>' thumbnails. That path is resolved through
 * config('filesystems.public_disk') at render time (storage_url()) —
 * 'public' locally, 'r2' in production — so the files need to actually
 * exist on THAT disk, not just be copied to the local filesystem (which
 * is what docker/start.sh used to do unconditionally, working by
 * accident locally and silently broken once PUBLIC_UPLOAD_DISK=r2).
 */
class SyncSeedImages extends Command
{
    protected $signature = 'seed:sync-images';
    protected $description = 'Upload the bundled demo product photos to the active public upload disk (idempotent)';

    public function handle(): int
    {
        $disk = config('filesystems.public_disk');
        $source = public_path('images/seed');

        if (! is_dir($source)) {
            $this->info('No public/images/seed directory found — nothing to sync.');
            return self::SUCCESS;
        }

        $uploaded = 0;
        $skipped = 0;

        foreach (scandir($source) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $key = "seed/{$file}";

            if (Storage::disk($disk)->exists($key)) {
                $skipped++;
                continue;
            }

            Storage::disk($disk)->put($key, file_get_contents("{$source}/{$file}"));
            $uploaded++;
        }

        $this->info("Seed images synced to '{$disk}' disk: {$uploaded} uploaded, {$skipped} already present.");
        return self::SUCCESS;
    }
}
