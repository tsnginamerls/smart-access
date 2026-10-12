<x-layouts.guest :title="$seller->rejection_reason ? __('seller.rejected_page_title') : __('seller.pending_page_title')">

    @php $isRejected = filled($seller->rejection_reason); @endphp

    <div class="text-center px-0 py-2 sm:py-0">

        {{-- Animated icon --}}
        <div class="relative w-24 h-24 mx-auto mb-6">
            @unless($isRejected)
                <div class="absolute inset-0 rounded-full bg-brand-100 animate-ping opacity-30"></div>
            @endunless
            <div class="relative w-24 h-24 {{ $isRejected ? 'bg-danger-100' : 'bg-brand-100' }} rounded-full flex items-center justify-center">
                @if($isRejected)
                    <svg class="w-11 h-11 text-danger-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                @else
                    <svg class="w-11 h-11 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                @endif
            </div>
        </div>

        <h2 class="text-2xl font-bold text-stone-800 mb-2">{{ $isRejected ? __('seller.rejected_heading') : __('seller.pending_heading') }}</h2>
        <p class="text-stone-500 text-sm mb-7 leading-relaxed max-w-xs mx-auto">
            {!! $isRejected ? __('seller.rejected_body') : __('seller.pending_body') !!}
        </p>

        @if($isRejected)
            {{-- Rejection reason card --}}
            <div class="bg-danger-50 border border-danger-200 rounded-2xl px-5 py-4 mb-6 text-left">
                <p class="text-[11px] font-bold text-danger-700 uppercase tracking-wide mb-1.5">{{ __('seller.rejected_reason_label') }}</p>
                <p class="text-sm text-danger-800 leading-relaxed">{{ $seller->rejection_reason }}</p>
            </div>

            <livewire:seller-resubmit-documents />
        @else
        {{-- Status steps card --}}
        <div class="bg-brand-50 border border-brand-200 rounded-2xl px-5 py-5 mb-6 text-left space-y-4">

            {{-- Step 1: Done --}}
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-success-500 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div class="pt-0.5">
                    <p class="text-sm font-semibold text-stone-800">{{ __('seller.pending_step1_title') }}</p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ auth()->user()->name }} &middot; {{ auth()->user()->phone }}</p>
                </div>
            </div>

            {{-- Connector line --}}
            <div class="ml-4 w-0.5 h-3 bg-brand-300 rounded-full"></div>

            {{-- Step 2: Pending --}}
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-full bg-brand-500 flex items-center justify-center shrink-0 shadow-sm ring-4 ring-brand-100">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="pt-0.5">
                    <p class="text-sm font-semibold text-stone-800">{{ __('seller.pending_step2_title') }}</p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.pending_step2_sub') }}</p>
                </div>
            </div>

            {{-- Connector line --}}
            <div class="ml-4 w-0.5 h-3 bg-stone-200 rounded-full"></div>

            {{-- Step 3: Locked --}}
            <div class="flex items-start gap-3 opacity-50">
                <div class="w-8 h-8 rounded-full bg-stone-200 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </div>
                <div class="pt-0.5">
                    <p class="text-sm font-semibold text-stone-500">{{ __('seller.pending_step3_title') }}</p>
                    <p class="text-xs text-stone-400 mt-0.5">{{ __('seller.pending_step3_sub') }}</p>
                </div>
            </div>
        </div>
        @endif

        <p class="text-xs text-stone-400 mb-6 leading-relaxed">
            {!! $isRejected ? __('seller.rejected_footer_note') : __('seller.pending_footer_note') !!}
        </p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full border border-stone-300 text-stone-600 font-medium py-2.5 rounded-xl hover:bg-stone-50 transition-colors text-sm flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                {{ __('seller.logout_button') }}
            </button>
        </form>

    </div>

</x-layouts.guest>
