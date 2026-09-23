<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Generates a data-only SQL backup: an INSERT statement for every row in
 * every table, excluding pure runtime/infrastructure tables (sessions,
 * cache, queue jobs, the migrations table itself). The schema is
 * deliberately NOT dumped here — it's already fully and correctly
 * reproducible from the migrations already in the codebase, and hand-
 * reconstructing CREATE TABLE DDL from introspection (indexes, defaults,
 * custom types, foreign keys...) is a much riskier way to arrive at the
 * same result. Restore procedure: fresh database -> `php artisan migrate`
 * -> run this file against it.
 *
 * Stored on config('filesystems.private_disk') — the same disk government
 * ID uploads use — since a full data dump contains real buyer/seller PII
 * (names, phone numbers, addresses, order history) and must never be
 * publicly reachable by a guessable URL.
 */
class DatabaseBackupService
{
    private const EXCLUDED_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    private const BACKUP_DIR = 'backups';

    public function disk()
    {
        return Storage::disk(config('filesystems.private_disk'));
    }

    public function create(): string
    {
        $filename = 'smart-market-' . now()->format('Y-m-d_His') . '.sql';
        $tmpPath = storage_path('app/tmp-backup-' . uniqid() . '.sql');

        $handle = fopen($tmpPath, 'w');
        fwrite($handle, "-- Smart Market data backup\n");
        fwrite($handle, "-- Generated: " . now()->toDateTimeString() . "\n");
        fwrite($handle, "-- Data only — restore against a freshly migrated database:\n");
        fwrite($handle, "--   php artisan migrate --force  (creates the schema)\n");
        fwrite($handle, "--   psql \$DATABASE_URL < this-file.sql  (loads the data)\n\n");
        fwrite($handle, "SET session_replication_role = 'replica';\n\n");

        $tables = Schema::getTableListing(null, false);

        foreach ($tables as $table) {
            if (in_array($table, self::EXCLUDED_TABLES, true)) {
                continue;
            }

            $columns = Schema::getColumnListing($table);
            if (empty($columns)) {
                continue;
            }

            $quotedColumns = implode(', ', array_map(fn ($c) => '"' . $c . '"', $columns));
            $rowCount = 0;

            DB::table($table)->orderBy($columns[0])->chunk(500, function ($rows) use ($handle, $table, $quotedColumns, $columns, &$rowCount) {
                foreach ($rows as $row) {
                    $row = (array) $row;
                    $values = implode(', ', array_map(function ($column) use ($row) {
                        $value = $row[$column];
                        if (is_null($value)) {
                            return 'NULL';
                        }
                        if (is_bool($value)) {
                            return $value ? 'TRUE' : 'FALSE';
                        }
                        return DB::connection()->getPdo()->quote((string) $value);
                    }, $columns));

                    fwrite($handle, "INSERT INTO \"{$table}\" ({$quotedColumns}) VALUES ({$values});\n");
                    $rowCount++;
                }
            });

            if ($rowCount > 0) {
                fwrite($handle, "\n");
            }
        }

        fwrite($handle, "SET session_replication_role = 'origin';\n");
        fclose($handle);

        $stream = fopen($tmpPath, 'r');
        $this->disk()->writeStream(self::BACKUP_DIR . '/' . $filename, $stream);
        fclose($stream);
        unlink($tmpPath);

        return $filename;
    }

    public function list(): Collection
    {
        $disk = $this->disk();

        if (! $disk->exists(self::BACKUP_DIR)) {
            return collect();
        }

        return collect($disk->files(self::BACKUP_DIR))
            ->filter(fn ($path) => str_ends_with($path, '.sql'))
            ->map(fn ($path) => [
                'filename'   => basename($path),
                'path'       => $path,
                'size'       => $disk->size($path),
                'created_at' => Carbon::createFromTimestamp($disk->lastModified($path)),
            ])
            ->sortByDesc('created_at')
            ->values();
    }

    public function delete(string $filename): void
    {
        $this->disk()->delete(self::BACKUP_DIR . '/' . basename($filename));
    }

    public function pathFor(string $filename): string
    {
        return self::BACKUP_DIR . '/' . basename($filename);
    }
}
