{{-- Landing page section heading: eyebrow pill, title, optional "see all" link. --}}
@props(['eyebrow', 'title', 'icon' => null, 'center' => false, 'href' => null, 'linkLabel' => null])

<div {{ $attributes->class(['mb-7', 'text-center max-w-2xl mx-auto' => $center, 'flex flex-wrap items-end justify-between gap-x-4 gap-y-3' => ! $center]) }}>
    <div class="min-w-0 max-w-3xl">
        <p class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-100 px-3 py-1 text-xs font-bold uppercase tracking-wider mb-3">
            @if($icon)<span aria-hidden="true">{{ $icon }}</span>@endif
            {{ $eyebrow }}
        </p>
        <h2 class="text-2xl sm:text-[2rem] leading-tight font-extrabold tracking-tight text-stone-900 text-balance">{{ $title }}</h2>
    </div>
    @if($href && ! $center)
        <a href="{{ $href }}" class="group shrink-0 inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-full border border-stone-200 bg-white text-sm font-semibold text-stone-700 hover:border-brand-300 hover:text-brand-700 transition duration-150">
            {{ $linkLabel }}
            <svg class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
    @endif
</div>
