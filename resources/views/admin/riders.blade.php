<x-layouts.dashboard title="Riders">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Riders</h1>
            <p class="text-xs text-stone-400 mt-0.5">Manage delivery riders and municipality assignments</p>
        </div>
    </x-slot:heading>

    <livewire:admin-riders />
</x-layouts.dashboard>
