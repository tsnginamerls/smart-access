<x-layouts.dashboard title="Error Logs">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Error Logs</h1>
            <p class="text-xs text-stone-400 mt-0.5">Recent application errors from storage/logs/laravel.log</p>
        </div>
    </x-slot:heading>

    <livewire:admin-error-logs />
</x-layouts.dashboard>
