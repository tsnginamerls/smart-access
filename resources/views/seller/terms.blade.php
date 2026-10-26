@php
    $user = auth()->user();
    $accepted = $user->hasAcceptedCurrentTerms();
@endphp
<x-layouts.dashboard :title="__('terms.title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>{{ __('terms.title') }}</x-slot:heading>

    <div class="max-w-3xl mx-auto space-y-5">
        @if(! $accepted)
            <x-ui.card class="border-brand-200 bg-brand-50">
                <h1 class="text-lg font-bold text-stone-900">{{ __('terms.accept_title') }}</h1>
                <p class="text-sm text-stone-600 mt-1">{{ $user->terms_version ? __('terms.accept_updated') : __('terms.accept_intro') }}</p>
            </x-ui.card>
        @else
            <x-ui.flash type="success">{{ __('terms.accepted_on', ['version' => $user->terms_version, 'date' => $user->terms_accepted_at->translatedFormat('F j, Y')]) }}</x-ui.flash>
        @endif

        <x-ui.card padding="lg">
            @include('partials.terms-body')
        </x-ui.card>

        @if(! $accepted)
            <form method="POST" action="{{ route('seller.terms.accept') }}" class="sticky bottom-[calc(4.5rem+env(safe-area-inset-bottom))] lg:bottom-4">
                @csrf
                <x-ui.card class="shadow-lg">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="accept" value="1" required class="mt-1 w-5 h-5 rounded border-stone-300 text-brand-600 focus:ring-brand-400 shrink-0">
                        <span class="text-sm text-stone-700 leading-snug">{{ __('terms.accept_checkbox') }}</span>
                    </label>
                    @error('accept') <p class="text-xs font-medium text-danger-600 mt-2" role="alert">{{ $message }}</p> @enderror
                    <x-ui.button type="submit" block class="mt-4">{{ __('terms.accept_button') }}</x-ui.button>
                </x-ui.card>
            </form>
        @endif
    </div>
</x-layouts.dashboard>
