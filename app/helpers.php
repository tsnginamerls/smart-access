<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('storage_url')) {
    /**
     * Public URL for a file on the app's public upload disk (see
     * config('filesystems.public_disk') — 'public' locally, 'r2' in
     * production). Replaces the old asset('storage/' . $path) pattern,
     * which only worked for the local disk's storage:link symlink.
     */
    function storage_url(?string $path): ?string
    {
        return $path ? Storage::disk(config('filesystems.public_disk'))->url($path) : null;
    }
}
