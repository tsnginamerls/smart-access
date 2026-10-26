<x-layouts.dashboard title="Reviews">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Review Analytics</h1>
            <p class="text-xs text-stone-400 mt-0.5">Product ratings, buyer feedback trends and seller reputation</p>
        </div>
    </x-slot:heading>

    <livewire:admin-reviews />
</x-layouts.dashboard>
