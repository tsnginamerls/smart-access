<x-layouts.dashboard title="Settings">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Settings</h1>
            <p class="text-xs text-stone-400 mt-0.5">Your account, site branding and security</p>
        </div>
    </x-slot:heading>

    {{-- The admin's own photo, name, email and phone (AccountDetailsForm). --}}
    <div id="my-account" class="mb-6 lg:max-w-3xl scroll-mt-24">
        <livewire:account-details-form />
    </div>

    <livewire:admin-settings />
</x-layouts.dashboard>
