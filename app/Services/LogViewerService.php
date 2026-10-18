<?php

namespace App\Services;

class LogViewerService
{
    // Hardcoded on purpose — never build this path from user input (path traversal).
    private static function path(): string
    {
        return storage_path('logs/laravel.log');
    }

    public static function exists(): bool
    {
        return file_exists(self::path());
    }

    public static function sizeBytes(): int
    {
        clearstatcache(true, self::path());

        return self::exists() ? (int) filesize(self::path()) : 0;
    }

    /**
     * Tail-read up to $maxBytes from the end of the log file and parse it into
     * entries (newest first). Reads only the tail, not the whole file, so this
     * stays fast even once the log grows into the tens of megabytes.
     */
    public static function entries(int $maxBytes = 3_000_000): array
    {
        $path = self::path();
        if (! file_exists($path)) {
            return [];
        }

        clearstatcache(true, $path);
        $size = (int) filesize($path);
        // An empty log (e.g. right after "Clear log") has nothing to read —
        // fread() with a length of 0 throws in PHP 8.
        if ($size === 0) {
            return [];
        }
        $start = max(0, $size - $maxBytes);

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }
        fseek($handle, $start);
        $chunk = (string) fread($handle, $size - $start);
        fclose($handle);

        // If we didn't start at the very beginning of the file, the first
        // line is likely a partial line cut mid-entry — drop it.
        if ($start > 0) {
            $firstNewline = strpos($chunk, "\n");
            $chunk = $firstNewline !== false ? substr($chunk, $firstNewline + 1) : '';
        }

        $lines = explode("\n", $chunk);
        $entries = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match('/^\[(?<date>[^\]]+)\]\s+(?<env>[\w-]+)\.(?<level>[A-Z]+):\s*(?<message>.*)$/', $line, $m)) {
                if ($current !== null) {
                    $entries[] = $current;
                }
                $current = [
                    'date'    => $m['date'],
                    'env'     => $m['env'],
                    'level'   => strtoupper($m['level']),
                    'message' => $m['message'],
                    'trace'   => '',
                ];
            } elseif ($current !== null && $line !== '') {
                $current['trace'] .= ($current['trace'] === '' ? '' : "\n") . $line;
            }
        }
        if ($current !== null) {
            $entries[] = $current;
        }

        return array_reverse($entries);
    }

    public static function clear(): bool
    {
        if (! self::exists()) {
            return true;
        }

        return file_put_contents(self::path(), '') !== false;
    }
}
