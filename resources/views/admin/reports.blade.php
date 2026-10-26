<x-layouts.dashboard title="Reports">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Reports</h1>
            <p class="text-xs text-stone-400 mt-0.5">Sales, earnings and commission reports — print or download</p>
        </div>
    </x-slot:heading>

    <livewire:admin-reports />
</x-layouts.dashboard>
