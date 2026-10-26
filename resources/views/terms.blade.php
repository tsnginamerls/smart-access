<x-layouts.app :title="__('terms.title')">
    <div class="max-w-3xl mx-auto px-4 py-8">
        <x-ui.card padding="lg">
            <div class="flex items-start justify-between gap-4 mb-5">
                <h1 class="text-xl sm:text-2xl font-bold text-stone-900">{{ __('terms.title') }}</h1>
                <x-ui.button variant="neutral" size="sm" onclick="window.print()" class="print:hidden shrink-0">{{ __('terms.print') }}</x-ui.button>
            </div>
            @include('partials.terms-body')
        </x-ui.card>
    </div>
</x-layouts.app>
