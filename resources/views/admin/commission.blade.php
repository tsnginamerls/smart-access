<x-layouts.dashboard title="Commission">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Commission</h1>
            <p class="text-xs text-stone-400 mt-0.5">Commission rates, earnings and settlements between the platform and sellers</p>
        </div>
    </x-slot:heading>

    <livewire:admin-commission />
</x-layouts.dashboard>
