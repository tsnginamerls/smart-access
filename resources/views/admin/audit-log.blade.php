<x-layouts.dashboard title="Audit Log">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Audit Log</h1>
            <p class="text-xs text-stone-400 mt-0.5">System activity trail — logins, inventory verifications, account actions, order completions</p>
        </div>
    </x-slot:heading>

    <livewire:admin-audit-log />
</x-layouts.dashboard>
