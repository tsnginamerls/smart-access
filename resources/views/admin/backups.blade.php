<x-layouts.dashboard title="Backups">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Backups</h1>
            <p class="text-xs text-stone-400 mt-0.5">Download and manage database backups</p>
        </div>
    </x-slot:heading>

    <livewire:admin-backups />
</x-layouts.dashboard>
