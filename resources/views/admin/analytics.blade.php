<x-layouts.dashboard title="Analytics">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Analytics</h1>
            <p class="text-xs text-stone-400 mt-0.5">Sales performance and marketplace insights</p>
        </div>
    </x-slot:heading>

    <livewire:admin-analytics />
</x-layouts.dashboard>
