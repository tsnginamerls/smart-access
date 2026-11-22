<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Support\Locations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * The buyer's home address on Settings: Municipality → Barangay (the official
 * lists in config/locations.php), purok, street, landmark and an optional map
 * pin inside the service area. Checkout pre-fills the delivery address from
 * these columns (BuyerCart::mount()), so editing them here is the way to
 * change the default delivery address.
 */
class BuyerAddressForm extends Component
{
    public string $municipality = '';
    public string $barangay = '';
    public string $purok = '';
    public string $street = '';
    public string $landmark = '';
    public ?float $lat = null;
    public ?float $lng = null;

    public function mount(): void
    {
        $user = Auth::user();
        // Nested in BuyerProfileForm: an account that can't shop (rider, seller…) just gets nothing.
        if (! $user?->canShop()) {
            return;
        }

        $this->municipality = in_array($user->municipality, Seller::MUNICIPALITIES, true) ? $user->municipality : '';
        // Older accounts typed their barangay freely; only keep an official one.
        $this->barangay = Locations::isBarangayOf($user->barangay, $this->municipality) ? $user->barangay : '';
        $this->purok = (string) $user->purok;
        $this->street = (string) $user->street;
        $this->landmark = (string) $user->landmark;
        $this->lat = $user->latitude !== null ? (float) $user->latitude : null;
        $this->lng = $user->longitude !== null ? (float) $user->longitude : null;
    }

    public function updatedMunicipality(string $value): void
    {
        if (! Locations::isBarangayOf($this->barangay, $value)) {
            $this->barangay = '';
        }
        $this->dispatch('sm-town-changed', town: $value);
    }

    public function clearPin(): void
    {
        $this->lat = null;
        $this->lng = null;
    }

    public function save(): void
    {
        abort_unless(Auth::user()?->canShop(), 403);

        $data = $this->validate([
            'municipality' => ['required', Rule::in(Seller::MUNICIPALITIES)],
            'barangay' => ['required', 'string', Locations::barangayRule($this->municipality)],
            'purok' => ['nullable', 'string', 'max:100'],
            'street' => ['nullable', 'string', 'max:150'],
            'landmark' => ['nullable', 'string', 'max:150'],
            // Same service-area box as Locations::coordinateRules(), on this form's property names.
            'lat' => ['nullable', 'numeric', 'between:8.5,10.5', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:125.5,126.6', 'required_with:lat'],
        ], [
            'barangay.in' => __('location.barangay_invalid', ['municipality' => $this->municipality]),
            'lat.between' => __('profile.pin_outside'),
            'lng.between' => __('profile.pin_outside'),
        ], [
            'municipality' => __('location.municipality'), 'barangay' => __('location.barangay'),
            'purok' => __('delivery.purok_label'), 'street' => __('delivery.street_label'), 'landmark' => __('delivery.landmark_label'),
        ]);

        Auth::user()->forceFill([
            'municipality' => $data['municipality'],
            'barangay' => $data['barangay'],
            'purok' => trim((string) $data['purok']) ?: null,
            'street' => trim((string) $data['street']) ?: null,
            'landmark' => trim((string) $data['landmark']) ?: null,
            'latitude' => $data['lat'],
            'longitude' => $data['lng'],
        ])->save();

        $this->dispatch('toast', message: __('profile.address_saved'), type: 'success');
    }

    public function render()
    {
        return Auth::user()?->canShop() ? view('livewire.buyer-address-form') : '<div></div>';
    }
}
