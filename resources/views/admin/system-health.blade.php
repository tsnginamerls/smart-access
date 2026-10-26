<x-layouts.dashboard title="System Health">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">System Health</h1>
            <p class="text-xs text-stone-400 mt-0.5">Database, cache, storage, queue, and third-party services at a glance</p>
        </div>
    </x-slot:heading>

    <livewire:admin-system-health />
</x-layouts.dashboard>
