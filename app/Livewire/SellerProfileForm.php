<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SellerProfileForm extends Component
{
    public string $business_name = '';
    public string $bio = '';
    public string $address = '';
    public string $lat = '';
    public string $lng = '';
    public string $gcash_number = '';
    public string $successMessage = '';

    public function mount(): void
    {
        $seller = Auth::user()->seller;
        $this->business_name = $seller->business_name ?? '';
        $this->bio           = $seller->bio ?? '';
        $this->address       = $seller->address ?? '';
        $this->lat           = $seller->latitude ?? '';
        $this->lng           = $seller->longitude ?? '';
        $this->gcash_number  = $seller->gcash_number ?? '';
    }

    public function save(): void
    {
        $this->validate([
            'business_name' => 'nullable|string|max:255',
            'bio'           => 'nullable|string',
            'address'       => 'nullable|string|max:500',
            'lat'           => 'nullable|numeric',
            'lng'           => 'nullable|numeric',
            'gcash_number'  => 'nullable|string|max:20',
        ]);

        Auth::user()->seller->update([
            'business_name' => $this->business_name ?: null,
            'bio'           => $this->bio ?: null,
            'address'       => $this->address ?: null,
            'latitude'      => $this->lat ?: null,
            'longitude'     => $this->lng ?: null,
            'gcash_number'  => $this->gcash_number ?: null,
        ]);

        $this->successMessage = 'Profile updated!';
    }

    public function render()
    {
        return view('livewire.seller-profile-form');
    }
}
