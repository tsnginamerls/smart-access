<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Handles the site logo upload as a plain HTML form POST (full page reload),
 * deliberately NOT going through Livewire's JS-driven upload pipeline.
 *
 * This exists because the Livewire-based upload (AdminSettings::save(), via
 * wire:model="logo") was unreliable in production — the request would hang
 * for minutes before failing, even though every underlying piece (disk
 * writes, the livewire-tmp directory, throttle middleware, and even the
 * exact production-signed upload URL hit directly) tested out instantly
 * fine in isolation. Rather than leave the feature broken while that stays
 * unexplained, this bypasses the JS upload pipeline entirely with a
 * standard multipart form submission, which needs nothing from the browser
 * beyond basic HTML form support.
 */
class AdminSettingsController extends Controller
{
    public function uploadLogo(Request $request): RedirectResponse
    {
        // TEMP: writes raw, framework-independent markers to their own file
        // (bypassing the Log facade/channel config entirely, in case that
        // itself is the thing failing silently in production) so a
        // mysterious 500 here is actually diagnosable. Remove once the
        // cause is found. Read via GET /__diag/upload-debug-log.
        $debugPath = storage_path('logs/upload-debug.log');
        $t0 = microtime(true);
        $mark = function (string $step) use ($debugPath, $t0) {
            $line = sprintf(
                "[%s] %s | elapsed=%ss mem=%sMB peak=%sMB\n",
                date('Y-m-d H:i:s'),
                $step,
                round(microtime(true) - $t0, 2),
                round(memory_get_usage(true) / 1048576, 1),
                round(memory_get_peak_usage(true) / 1048576, 1)
            );
            @file_put_contents($debugPath, $line, FILE_APPEND | LOCK_EX);
        };

        $mark('uploadLogo() entered');

        try {
            $request->validate([
                'logo' => 'required|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            ]);
            $mark('validated');

            $settings = SiteSetting::current();
            $mark('fetched current settings');

            if ($settings->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
                $mark('deleted old logo');
            }

            $path = $request->file('logo')->store('branding', 'public');
            $mark('stored new file: ' . $path);

            $settings->update(['logo_path' => $path]);
            $mark('updated DB row');

            AuditService::log('settings.updated', 'Admin updated the site logo.', $settings);
            $mark('wrote audit log');
        } catch (Throwable $e) {
            $mark('EXCEPTION: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            @file_put_contents($debugPath, $e->getTraceAsString() . "\n", FILE_APPEND | LOCK_EX);
            throw $e;
        }

        return redirect()->route('admin.settings')->with('status', 'Logo updated.');
    }
}
