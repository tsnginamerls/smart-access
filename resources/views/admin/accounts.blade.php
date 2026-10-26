<x-layouts.dashboard title="Account Actions">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Account Actions</h1>
            <p class="text-xs text-stone-400 mt-0.5">Suspended, banned and removed accounts · possible duplicates</p>
        </div>
    </x-slot:heading>

    <livewire:admin-accounts />
</x-layouts.dashboard>
