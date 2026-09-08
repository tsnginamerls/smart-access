<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
        $request->validate([
            'logo' => 'required|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
        ]);

        // TEMP: production's default log channel is stderr (see render.yaml),
        // so nothing here reaches storage/logs/laravel.log where the admin
        // Error Logs page reads from. Force this whole path onto the
        // 'single' file channel, with per-step timing, so a mysterious slow
        // 500 here is actually diagnosable. Remove once the cause is found.
        $log = Log::channel('single');
        $t0 = microtime(true);
        $mark = fn (string $step) => $log->info("Logo upload step: {$step}", [
            'elapsed_s' => round(microtime(true) - $t0, 2),
            'memory_mb' => round(memory_get_usage(true) / 1048576, 1),
            'peak_mb'   => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);

        try {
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
            $log->error('Logo upload failed: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        return redirect()->route('admin.settings')->with('status', 'Logo updated.');
    }
}
