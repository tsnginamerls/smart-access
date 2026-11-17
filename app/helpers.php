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

if (! function_exists('brand_asset')) {
    /**
     * URL of a bundled logo/icon file with a version tag (?v=<last change>),
     * so browsers fetch the new file as soon as the logo changes instead of
     * keeping a cached copy for the 7 days nginx allows static files.
     */
    function brand_asset(string $path): string
    {
        $file = public_path($path);

        return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}
