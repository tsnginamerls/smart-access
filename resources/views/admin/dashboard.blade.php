<x-layouts.dashboard title="Admin Dashboard">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Admin Dashboard</h1>
            <p class="text-xs text-stone-400 mt-0.5">Carcanmadcarlan · Smart Market</p>
        </div>
    </x-slot:heading>

    <livewire:admin-overview />
</x-layouts.dashboard>
