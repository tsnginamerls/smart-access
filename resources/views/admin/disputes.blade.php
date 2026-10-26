<x-layouts.dashboard title="Disputes &amp; Reports">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Disputes &amp; Reports</h1>
            <p class="text-xs text-stone-400 mt-0.5">Buyer-reported issues on completed or cancelled orders</p>
        </div>
    </x-slot:heading>

    <livewire:admin-disputes />
</x-layouts.dashboard>
