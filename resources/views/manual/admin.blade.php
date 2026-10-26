<x-layouts.dashboard title="Admin Manual">
    <x-slot:sidebar><x-admin.sidebar /></x-slot:sidebar>

    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">Administrator Manual</h1>
            <p class="text-xs text-stone-400 mt-0.5">How to run the platform, step by step</p>
        </div>
    </x-slot:heading>

    @include('manual.partials.body')
</x-layouts.dashboard>
