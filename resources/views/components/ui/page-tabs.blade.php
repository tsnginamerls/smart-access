{{--
    Section tabs for a long page (Admin → Reviews, Admin → Commission).
    The Livewire component holds a URL-bound #[Url] $tab, so a tab can be
    linked and survives a reload.

    <x-ui.page-tabs :active="$tab" :tabs="[
        'overview' => ['label' => 'Overview'],
        'reviews'  => ['label' => 'Reviews', 'count' => 2, 'tone' => 'warning'],
    ]" />

    count (optional) shows a badge; tone warning = needs action.
--}}
@props(['tabs' => [], 'active' => null, 'property' => 'tab'])

<nav {{ $attributes->merge(['class' => '-mx-4 px-4 sm:mx-0 sm:px-0 overflow-x-auto']) }} aria-label="Sections">
    <div role="tablist" class="inline-flex min-w-full sm:min-w-0 gap-1 bg-white border border-stone-200 rounded-2xl p-1 shadow-sm">
        @foreach($tabs as $key => $tab)
            @php $on = $active === $key; $count = $tab['count'] ?? null; @endphp
            <button type="button" role="tab" id="tab-{{ $key }}" aria-selected="{{ $on ? 'true' : 'false' }}"
                    wire:click="$set('{{ $property }}', '{{ $key }}')" data-tab="{{ $key }}"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl text-sm font-semibold whitespace-nowrap transition-colors duration-150
                           {{ $on ? 'bg-stone-900 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50' }}">
                @isset($tab['icon'])<span aria-hidden="true">{{ $tab['icon'] }}</span>@endisset
                {{ $tab['label'] }}
                @if($count)
                    <span class="min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold leading-5 tabular-nums
                                 {{ ($tab['tone'] ?? null) === 'warning' ? 'bg-warning-400 text-stone-900' : ($on ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600') }}">{{ $count }}</span>
                @endif
            </button>
        @endforeach
    </div>
</nav>
