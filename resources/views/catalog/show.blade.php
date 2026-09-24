<x-layouts.app title="Product">
    {{-- Idea #9: see home.blade.php for the full explanation. --}}
    @push('head')
    <style>
        @view-transition { navigation: auto; }
    </style>
    @endpush

    <livewire:product-detail />
</x-layouts.app>
