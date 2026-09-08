<?php

namespace App\Livewire;

use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class AdminSettings extends Component
{
    use WithFileUploads;

    public string $site_name = '';
    public string $tagline = '';

    public $logo = null;              // new upload (TemporaryUploadedFile)
    public ?string $currentLogo = null; // path already saved in DB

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
            Storage::disk('public')->delete($this->currentLogo);
        }

        SiteSetting::current()->update(['logo_path' => null]);
        $this->currentLogo = null;
        $this->logo = null;

        AuditService::log('settings.logo_removed', 'Admin removed the site logo (reverted to default).');
        $this->dispatch('toast', message: 'Logo removed — using default.', type: 'warning');
    }

    public function save(): void
    {
        $this->validate([
            'site_name' => 'required|string|max:255',
            'tagline'   => 'nullable|string|max:255',
            'logo'      => 'nullable|image|max:2048',
        ]);

        $settings = SiteSetting::current();

        if ($this->logo) {
            if ($this->currentLogo) {
                Storage::disk('public')->delete($this->currentLogo);
            }
            $this->currentLogo = $this->logo->store('branding', 'public');
            $this->logo = null;
        }

        $settings->update([
            'site_name' => $this->site_name,
            'tagline'   => $this->tagline ?: null,
            'logo_path' => $this->currentLogo,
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
