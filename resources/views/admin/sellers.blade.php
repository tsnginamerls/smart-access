@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endpush

<x-layouts.dashboard title="Manage Sellers">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Sellers</h1>
            <p class="text-xs text-stone-400 mt-0.5">Manage and verify seller accounts</p>
        </div>
    </x-slot:heading>

    <livewire:admin-sellers />
</x-layouts.dashboard>
