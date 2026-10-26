<x-layouts.dashboard title="Settings">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Settings</h1>
            <p class="text-xs text-stone-400 mt-0.5">Customize site branding — logo, name, and tagline</p>
        </div>
    </x-slot:heading>

    <livewire:admin-settings />
</x-layouts.dashboard>
