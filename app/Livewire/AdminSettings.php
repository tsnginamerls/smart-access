<?php

namespace App\Livewire;

use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class AdminSettings extends Component
{
    public string $site_name = '';
    public string $tagline = '';

    // Logo path already saved in DB. The logo is uploaded via a plain HTML
    // form + AdminSettingsController::uploadLogo(), not through Livewire —
    // see that controller's docblock for why. removeLogo() below is
    // unaffected since deleting doesn't involve a file upload.
    public ?string $currentLogo = null;

    public function mount(): void
    {
        $settings = SiteSetting::current();

        $this->site_name   = $settings->site_name;
        $this->tagline      = $settings->tagline ?? '';
        $this->currentLogo = $settings->logo_path;
    }

    public function removeLogo(): void
    {
        if ($this->currentLogo) {
            Storage::disk(config('filesystems.public_disk'))->delete($this->currentLogo);
        }

        SiteSetting::current()->update(['logo_path' => null]);
        $this->currentLogo = null;

        AuditService::log('settings.logo_removed', 'Admin removed the site logo (reverted to default).');
        $this->dispatch('toast', message: 'Logo removed — using default.', type: 'warning');
    }

    public function save(): void
    {
        $this->validate([
            'site_name' => 'required|string|max:255',
            'tagline'   => 'nullable|string|max:255',
        ]);

        $settings = SiteSetting::current();

        $settings->update([
            'site_name' => $this->site_name,
            'tagline'   => $this->tagline ?: null,
        ]);

        AuditService::log('settings.updated', 'Admin updated site branding settings.', $settings, [
            'site_name' => $this->site_name,
            'tagline'   => $this->tagline,
        ]);

        $this->dispatch('toast', message: 'Settings saved.', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin-settings');
    }
}
