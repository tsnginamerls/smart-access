<?php

namespace App\Livewire;

use App\Models\User;
use App\Rules\DeliverableEmail;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "My account" for the roles that had no way to edit their own details:
 * admins (Admin → Settings) and riders (rider dashboard). Photo, name, email
 * and phone; riders also their vehicle. Buyers and sellers keep their own
 * forms (BuyerProfileForm, SellerProfileForm).
 *
 * Email: admins sign in with it and riders get their sign-in codes there, so
 * it is required and must be deliverable (same rule as registration).
 * Phone: a Philippine mobile number, stored as 09XXXXXXXXX, never one another
 * account already uses in any format (User::findByPhone). Every change is
 * audit-logged with the fields that changed (never their values).
 * Passwords still change only through "Forgot password" on the log-in page.
 */
class AccountDetailsForm extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $vehicleType = '';

    public $photo = null;
    public ?string $currentAvatar = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || $user->isRider()), 403);

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) $user->phone;
        $this->vehicleType = (string) $user->vehicle_type;
        $this->currentAvatar = $user->avatar;
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo', ['photo' => 'nullable|image|max:2048']);
    }

    public function removePhoto(): void
    {
        $user = Auth::user();
        if ($this->currentAvatar) {
            Storage::disk(config('filesystems.public_disk'))->delete($this->currentAvatar);
            $user->update(['avatar' => null]);
            AuditService::log('user.profile_updated', "{$user->name} removed their profile photo.", $user, ['fields' => ['avatar']]);
        }
        $this->currentAvatar = null;
        $this->photo = null;
        $this->dispatch('toast', message: $this->t('profile.photo_removed'), type: 'success');
    }

    public function save(): void
    {
        $user = Auth::user();
        $this->name = trim(preg_replace('/\s+/', ' ', $this->name));
        $this->email = trim($this->email);
        $this->phone = self::normalizePhone($this->phone);

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/\pL/u'],
            // Deliverability is checked only for a new address: the seeded demo
            // emails (@smartmarket.ph) aren't real inboxes but must stay saveable.
            'email' => array_values(array_filter(['required', 'string', 'max:255', 'email:rfc',
                strcasecmp($this->email, (string) $user->email) !== 0 ? new DeliverableEmail() : null,
                Rule::unique('users', 'email')->ignore($user->id)])),
            'phone' => ['required', 'regex:/^09\d{9}$/'],
            'vehicleType' => $user->isRider() ? ['required', Rule::in(User::VEHICLE_TYPES)] : ['nullable'],
            'photo' => 'nullable|image|max:2048',
        ], [
            'name.regex' => $this->t('profile.name_letters'),
            'phone.regex' => $this->t('profile.phone_format'),
        ], [
            'name' => $this->t('profile.name'), 'email' => $this->t('profile.email'), 'phone' => $this->t('profile.phone'),
            'vehicleType' => $this->t('profile.vehicle'), 'photo' => $this->t('profile.photo'),
        ]);

        $taken = User::findByPhone($this->phone);
        if ($taken && $taken->id !== $user->id) {
            $this->addError('phone', $this->t('profile.phone_taken'));

            return;
        }

        $updates = ['name' => $this->name, 'email' => $this->email, 'phone' => $this->phone];
        if ($this->photo) {
            if ($this->currentAvatar) {
                Storage::disk(config('filesystems.public_disk'))->delete($this->currentAvatar);
            }
            $this->currentAvatar = $this->photo->store('avatars', config('filesystems.public_disk'));
            $this->photo = null;
            $updates['avatar'] = $this->currentAvatar;
        }

        $user->fill($updates);
        if ($user->isRider()) {
            $user->forceFill(['vehicle_type' => $this->vehicleType]);
        }
        $changed = array_keys($user->getDirty());

        if ($changed === []) {
            $this->dispatch('toast', message: $this->t('profile.nothing_changed'), type: 'info');

            return;
        }

        $user->save();
        AuditService::log('user.profile_updated', "{$user->name} updated their account details.", $user, ['fields' => $changed]);
        $this->dispatch('toast', message: $this->t('profile.saved'), type: 'success');
    }

    /** Admin screens stay English; riders read their own language. */
    private function t(string $key): string
    {
        return __($key, [], Auth::user()?->isAdmin() ? 'en' : null);
    }

    /** "+63 917-123 4567", "639171234567", "9171234567" → "09171234567". */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '63')) {
            $digits = '0' . substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    public function render()
    {
        return view('livewire.account-details-form', [
            'isRider' => Auth::user()->isRider(),
            'loc' => Auth::user()->isAdmin() ? 'en' : null,
        ]);
    }
}
