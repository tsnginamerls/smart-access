<x-layouts.guest title="Rider Application">

    @php $status = auth()->user()->rider_application_status; @endphp

    <div class="text-center px-0 py-2 sm:py-0">

        @if($status === 'rejected')
            {{-- Rejected icon --}}
            <div class="relative w-24 h-24 mx-auto mb-6">
                <div class="relative w-24 h-24 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-11 h-11 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-stone-800 mb-2">{{ __('auth.rider_app_rejected_title') }}</h2>
            <p class="text-stone-500 text-sm mb-5 leading-relaxed max-w-xs mx-auto">
                {{ __('auth.rider_app_rejected_body') }}
            </p>

            @if(auth()->user()->rider_application_rejection_reason)
                <div class="bg-red-50 border border-red-200 rounded-2xl px-5 py-4 mb-6 text-left">
                    <p class="text-[10px] font-bold text-red-600 uppercase tracking-widest mb-1.5">{{ __('auth.rider_app_rejected_reason_label') }}</p>
                    <p class="text-sm text-red-800 leading-relaxed">{{ auth()->user()->rider_application_rejection_reason }}</p>
                </div>
            @endif

            <p class="text-xs text-stone-400 mb-6 leading-relaxed">
                {{ __('auth.rider_app_rejected_note') }}
            </p>
        @else
            {{-- Pending icon --}}
            <div class="relative w-24 h-24 mx-auto mb-6">
                <div class="absolute inset-0 rounded-full bg-orange-100 animate-ping opacity-30"></div>
                <div class="relative w-24 h-24 bg-orange-100 rounded-full flex items-center justify-center">
                    <svg class="w-11 h-11 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-stone-800 mb-2">{{ __('auth.rider_app_pending_title') }}</h2>
            <p class="text-stone-500 text-sm mb-7 leading-relaxed max-w-xs mx-auto">
                {!! __('auth.rider_app_pending_body') !!}
            </p>

            {{-- Status steps card --}}
            <div class="bg-orange-50 border border-orange-200 rounded-2xl px-5 py-5 mb-6 text-left space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="pt-0.5">
                        <p class="text-sm font-semibold text-stone-800">{{ __('auth.rider_app_step1_title') }}</p>
                        <p class="text-xs text-stone-500 mt-0.5">{{ auth()->user()->name }} &middot; {{ auth()->user()->phone }}</p>
                    </div>
                </div>

                <div class="ml-4 w-0.5 h-3 bg-orange-300 rounded-full"></div>

                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-orange-500 flex items-center justify-center shrink-0 shadow-sm ring-4 ring-orange-100">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="pt-0.5">
                        <p class="text-sm font-semibold text-stone-800">{{ __('auth.rider_app_step2_title') }}</p>
                        <p class="text-xs text-stone-500 mt-0.5">{{ __('auth.rider_app_step2_sub') }}</p>
                    </div>
                </div>

                <div class="ml-4 w-0.5 h-3 bg-stone-200 rounded-full"></div>

                <div class="flex items-start gap-3 opacity-50">
                    <div class="w-8 h-8 rounded-full bg-stone-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16l-4-4m0 0l4-4m-4 4h18"/>
                        </svg>
                    </div>
                    <div class="pt-0.5">
                        <p class="text-sm font-semibold text-stone-500">{{ __('auth.rider_app_step3_title') }}</p>
                        <p class="text-xs text-stone-400 mt-0.5">{{ __('auth.rider_app_step3_sub') }}</p>
                    </div>
                </div>
            </div>

            <p class="text-xs text-stone-400 mb-6 leading-relaxed">
                {{ __('auth.rider_app_footer_note') }}
            </p>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full border border-stone-300 text-stone-600 font-medium py-2.5 rounded-xl hover:bg-stone-50 transition-colors text-sm flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Logout
            </button>
        </form>

    </div>

</x-layouts.guest>
