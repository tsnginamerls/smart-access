<x-layouts.dashboard title="Inventory">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Inventory · Seller Records</h1>
            <p class="text-xs text-stone-400 mt-0.5">Seller verification and accreditation records with stock on hand</p>
        </div>
    </x-slot:heading>

    <livewire:admin-inventory />
</x-layouts.dashboard>
