<x-layouts.dashboard title="Seller Dashboard">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">Dashboard</h1>
            <p class="text-sm text-stone-500 mt-0.5">Your store performance at a glance</p>
        </div>
    </x-slot:heading>
    <livewire:seller-dashboard />
</x-layouts.dashboard>
