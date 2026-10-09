<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class BuyerProfileForm extends Component
{
    use WithFileUploads;

    public string $name  = '';
    public string $email = '';
    public string $phone = '';

    public $photo = null;
    public ?string $currentAvatar = null;

    public string $successMessage = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->name          = $user->name ?? '';
        $this->email         = $user->email ?? '';
        $this->phone         = $user->phone ?? '';
        $this->currentAvatar = $user->avatar;
    }

    public function removePhoto(): void
    {
        if ($this->currentAvatar) {
            Storage::disk(config('filesystems.public_disk'))->delete($this->currentAvatar);
            Auth::user()->update(['avatar' => null]);
            $this->currentAvatar = null;
        }
        $this->photo = null;
    }

    public function save(): void
    {
        $user = Auth::user();

        $this->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'phone'            => 'nullable|string|max:20|unique:users,phone,' . $user->id,
            'photo'            => 'nullable|image|max:2048',
        ]);

        $updates = ['name' => $this->name];
        if ($this->email) $updates['email'] = $this->email;
        if ($this->phone) $updates['phone'] = $this->phone;

        if ($this->photo) {
            if ($this->currentAvatar) {
                Storage::disk(config('filesystems.public_disk'))->delete($this->currentAvatar);
            }
            $this->currentAvatar = $this->photo->store('avatars', config('filesystems.public_disk'));
            $this->photo = null;
        }
        $updates['avatar'] = $this->currentAvatar;

        $user->update($updates);

        $this->successMessage   = __('buyer.settings_saved_toast');
    }

    public function render()
    {
        return view('livewire.buyer-profile-form');
    }
}
