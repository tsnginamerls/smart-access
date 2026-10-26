<x-layouts.dashboard title="Manage Buyers">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Buyers</h1>
            <p class="text-xs text-stone-400 mt-0.5">Review buyer identity verification</p>
        </div>
    </x-slot:heading>

    <livewire:admin-buyers />
</x-layouts.dashboard>
