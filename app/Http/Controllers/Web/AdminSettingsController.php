<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Handles the site logo upload as a plain HTML form POST (full page reload),
 * rather than through Livewire's JS-driven upload pipeline.
 */
class AdminSettingsController extends Controller
{
    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => 'required|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
        ]);

        $settings = SiteSetting::current();

        if ($settings->logo_path) {
            Storage::disk(config('filesystems.public_disk'))->delete($settings->logo_path);
        }

        $path = $request->file('logo')->store('branding', config('filesystems.public_disk'));
        $settings->update(['logo_path' => $path]);

        AuditService::log('settings.updated', 'Admin updated the site logo.', $settings);

        return redirect()->route('admin.settings')->with('status', 'Logo updated.');
    }
}
