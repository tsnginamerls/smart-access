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
        // so a failure here never reaches storage/logs/laravel.log where the
        // admin Error Logs page reads from. Force this one path onto the
        // 'single' file channel so a real 500 here is actually diagnosable.
        // Remove this try/catch once the cause is found.
        try {
            $settings = SiteSetting::current();

            if ($settings->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }

            $path = $request->file('logo')->store('branding', 'public');
            $settings->update(['logo_path' => $path]);

            AuditService::log('settings.updated', 'Admin updated the site logo.', $settings);
        } catch (Throwable $e) {
            Log::channel('single')->error('Logo upload failed: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        return redirect()->route('admin.settings')->with('status', 'Logo updated.');
    }
}
