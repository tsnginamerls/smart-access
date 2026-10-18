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
 * Tables are written in foreign-key dependency order (parents before the
 * children that reference them — see orderTablesByDependency()) rather
 * than relying on `SET session_replication_role = 'replica'` to bypass FK
 * checking during restore. That command requires Postgres superuser (or an
 * explicit SET privilege grant), which a managed database's own app-level
 * user often doesn't have — a restore could fail with a permissions error
 * on exactly the command meant to make it safe. Dependency-ordered inserts
 * never hit an FK violation in the first place, so they restore correctly
 * under any database user's normal privileges. (No table here has a
 * self-referencing foreign key, e.g. a parent_id — if one's ever added,
 * this ordering would need row-level, not just table-level, ordering too.)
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
        fwrite($handle, "--   psql \$DATABASE_URL < this-file.sql  (loads the data)\n");
        fwrite($handle, "-- Tables below are already ordered so every foreign key a row\n");
        fwrite($handle, "-- points to was inserted earlier in this same file — no elevated\n");
        fwrite($handle, "-- database privileges are required to load it.\n\n");

        $tables = $this->orderTablesByDependency(
            array_values(array_diff(Schema::getTableListing(null, false), self::EXCLUDED_TABLES))
        );

        foreach ($tables as $table) {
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

        fclose($handle);

        $stream = fopen($tmpPath, 'r');
        $this->disk()->writeStream(self::BACKUP_DIR . '/' . $filename, $stream);
        fclose($stream);
        unlink($tmpPath);

        return $filename;
    }

    /**
     * Topologically sorts $tables so every table appears after every other
     * table it has a foreign key into (its dependencies) — a plain
     * depth-first post-order traversal. A cycle (which no table in this
     * schema currently has) is broken defensively rather than looping
     * forever; it would need row-level ordering to restore cleanly anyway,
     * which is out of scope for a table-level sort.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function orderTablesByDependency(array $tables): array
    {
        $tableSet = array_flip($tables);
        $dependencies = [];

        foreach ($tables as $table) {
            $dependencies[$table] = collect(Schema::getForeignKeys($table))
                ->pluck('foreign_table')
                ->filter(fn ($target) => $target !== $table && isset($tableSet[$target]))
                ->unique()
                ->values()
                ->all();
        }

        $ordered = [];
        $done = [];
        $visiting = [];

        $visit = function (string $table) use (&$visit, &$ordered, &$done, &$visiting, $dependencies) {
            if (isset($done[$table]) || isset($visiting[$table])) {
                return;
            }
            $visiting[$table] = true;
            foreach ($dependencies[$table] as $dependency) {
                $visit($dependency);
            }
            unset($visiting[$table]);
            $done[$table] = true;
            $ordered[] = $table;
        };

        foreach ($tables as $table) {
            $visit($table);
        }

        return $ordered;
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

    /**
     * Whether backups survive a restart/redeploy. True for R2 (any
     * non-local private disk), outside production, and on Railway when a
     * volume is mounted over storage/app — Railway sets
     * RAILWAY_VOLUME_MOUNT_PATH (filesystems.railway_volume_path) for an
     * attached volume. STORAGE_PERSISTENT (filesystems.local_is_persistent)
     * covers any other host with persistent local storage.
     */
    public function storageIsPersistent(): bool
    {
        if (config('filesystems.private_disk') !== 'local' || ! app()->environment('production')) {
            return true;
        }
        if (config('filesystems.local_is_persistent')) {
            return true;
        }

        $mount = rtrim(str_replace('\\', '/', (string) config('filesystems.railway_volume_path')), '/');
        $storage = rtrim(str_replace('\\', '/', storage_path('app')), '/');

        return $mount !== '' && ($storage === $mount || str_starts_with($storage, $mount . '/'));
    }

    /** Deletes all but the $keep newest backups; returns how many were removed. */
    public function prune(int $keep): int
    {
        $old = $this->list()->slice(max(0, $keep));
        $old->each(fn ($b) => $this->disk()->delete($b['path']));

        return $old->count();
    }
}
