<x-layouts.dashboard title="Orders">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">Orders</h1>
            <p class="text-sm text-stone-500 mt-0.5">Manage and fulfill incoming customer orders</p>
        </div>
    </x-slot:heading>
    <livewire:seller-orders />
</x-layouts.dashboard>
