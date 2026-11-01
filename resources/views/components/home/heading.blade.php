{{-- Landing page section heading: eyebrow pill, title, optional "see all" link. `dark` for the dark band. --}}
@props(['eyebrow', 'title', 'icon' => null, 'center' => false, 'href' => null, 'linkLabel' => null, 'dark' => false])

<div {{ $attributes->class(['mb-7', 'text-center max-w-2xl mx-auto' => $center, 'flex flex-wrap items-end justify-between gap-x-4 gap-y-3' => ! $center]) }}>
    <div class="min-w-0 max-w-3xl">
        <p @class([
            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider mb-3 ring-1',
            'bg-white/10 text-brand-200 ring-white/15' => $dark,
            'bg-white text-brand-700 ring-brand-100 shadow-sm' => ! $dark,
        ])>
            @if($icon)<span aria-hidden="true">{{ $icon }}</span>@endif
            {{ $eyebrow }}
        </p>
        <h2 @class(['text-2xl sm:text-[2rem] leading-tight font-extrabold tracking-tight text-balance', 'text-white' => $dark, 'text-stone-900' => ! $dark])>{{ $title }}</h2>
    </div>
    @if($href && ! $center)
        <a href="{{ $href }}" @class([
            'group shrink-0 inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-full border text-sm font-semibold transition duration-150',
            'border-white/20 bg-white/5 text-white hover:bg-white/10' => $dark,
            'border-stone-200 bg-white text-stone-700 hover:border-brand-300 hover:text-brand-700' => ! $dark,
        ])>
            {{ $linkLabel }}
            <svg class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
        </a>
    @endif
</div>
