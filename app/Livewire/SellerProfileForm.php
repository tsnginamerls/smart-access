<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithFileUploads;

class SellerProfileForm extends Component
{
    use WithFileUploads;

    // Personal info
    public string $name         = '';
    public string $email        = '';
    public string $phone        = '';
    public string $new_password = '';
    public string $confirm_password = '';

    // Business info
    public string $business_name = '';
    public string $bio           = '';
    public string $gcash_number  = '';

    // Location
    public string $address = '';
    public string $municipality = '';
    public string $lat     = '';
    public string $lng     = '';

    // Profile photo
    public $photo = null;           // new upload (TemporaryUploadedFile)
    public ?string $currentPhoto = null;  // path already saved in DB

    public string $successMessage = '';

    public function mount(): void
    {
        $user   = Auth::user();
        $seller = $user->seller;

        $this->name  = $user->name ?? '';
        $this->email = $user->email ?? '';
        $this->phone = $user->phone ?? '';

        $this->business_name = $seller->business_name ?? '';
        $this->bio           = $seller->bio ?? '';
        $this->gcash_number  = $seller->gcash_number ?? '';
        $this->address       = $seller->address ?? '';
        $this->municipality  = $seller->municipality ?? '';
        $this->lat           = $seller->latitude ?? '';
        $this->lng           = $seller->longitude ?? '';
        $this->currentPhoto  = $seller->profile_photo ?? null;
    }

    public function removePhoto(): void
    {
        if ($this->currentPhoto) {
            Storage::disk(config('filesystems.public_disk'))->delete($this->currentPhoto);
            Auth::user()->seller->update(['profile_photo' => null]);
            $this->currentPhoto = null;
        }
        $this->photo = null;
    }

    public function save(): void
    {
        $user = Auth::user();

        $rules = [
            'name'             => 'required|string|max:255',
            'email'            => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'phone'            => 'nullable|string|max:20|unique:users,phone,' . $user->id,
            'business_name'    => 'nullable|string|max:255',
            'bio'              => 'nullable|string',
            'gcash_number'     => 'nullable|string|max:20',
            'address'          => 'nullable|string|max:500',
            'municipality'     => 'nullable|in:' . implode(',', \App\Models\Seller::MUNICIPALITIES),
            'lat'              => 'nullable|numeric',
            'lng'              => 'nullable|numeric',
            'photo'            => 'nullable|image|max:5120',
            'new_password'     => ['nullable', Password::default()],
            'confirm_password' => 'nullable|same:new_password',
        ];

        $this->validate($rules);

        // Personal info
        $userUpdates = ['name' => $this->name];
        if ($this->email) $userUpdates['email'] = $this->email;
        if ($this->phone) $userUpdates['phone'] = $this->phone;
        if ($this->new_password) {
            $userUpdates['password'] = Hash::make($this->new_password);
        }
        $user->update($userUpdates);

        // Profile photo
        if ($this->photo) {
            if ($this->currentPhoto) {
                Storage::disk(config('filesystems.public_disk'))->delete($this->currentPhoto);
            }
            $path = $this->photo->store('sellers/photos', config('filesystems.public_disk'));
            $this->currentPhoto = $path;
            $this->photo = null;
        }

        // Seller info
        $user->seller->update([
            'profile_photo' => $this->currentPhoto,
            'business_name' => $this->business_name ?: null,
            'bio'           => $this->bio ?: null,
            'gcash_number'  => $this->gcash_number ?: null,
            'address'       => $this->address ?: null,
            'municipality'  => $this->municipality ?: null,
            'latitude'      => $this->lat ?: null,
            'longitude'     => $this->lng ?: null,
        ]);

        $this->new_password     = '';
        $this->confirm_password = '';
        $this->successMessage   = __('seller.profile_updated_toast');
    }

    public function render()
    {
        return view('livewire.seller-profile-form');
    }
}
