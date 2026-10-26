<x-layouts.dashboard title="Products & Stock">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Inventory · Products &amp; Stock</h1>
            <p class="text-xs text-stone-400 mt-0.5">Review listings, check stock, seals and featured products</p>
        </div>
    </x-slot:heading>

    <livewire:admin-products />
</x-layouts.dashboard>
