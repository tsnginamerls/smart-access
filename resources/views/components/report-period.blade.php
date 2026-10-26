{{-- Period picker for Reports / Commission: preset chips + a custom from–to
     range. Binds to the Livewire properties `period`, `from` and `to`. --}}
@props(['period', 'locale' => null, 'dark' => 'bg-stone-900'])

<div {{ $attributes->class('flex flex-wrap items-end gap-2') }}>
    <div class="flex flex-wrap gap-1.5">
        @foreach(\App\Support\ReportPeriod::PRESETS as $preset)
            <button type="button" wire:click="$set('period', '{{ $preset }}')"
                    class="min-h-[44px] px-3 rounded-xl text-sm font-semibold whitespace-nowrap border transition-colors {{ $period === $preset ? $dark . ' text-white border-transparent shadow-sm' : 'bg-white text-stone-600 border-stone-200 hover:bg-stone-50' }}">
                {{ __('reports.period_' . $preset, [], $locale) }}
            </button>
        @endforeach
    </div>
    @if($period === 'custom')
        <div class="flex flex-wrap items-end gap-2">
            <label class="text-xs font-medium text-stone-600">
                {{ __('reports.from', [], $locale) }}
                <input type="date" wire:model.live="from" max="{{ now()->toDateString() }}"
                       class="block mt-1 min-h-[44px] rounded-xl border border-stone-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200 focus:border-brand-500">
            </label>
            <label class="text-xs font-medium text-stone-600">
                {{ __('reports.to', [], $locale) }}
                <input type="date" wire:model.live="to" max="{{ now()->toDateString() }}"
                       class="block mt-1 min-h-[44px] rounded-xl border border-stone-300 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-200 focus:border-brand-500">
            </label>
        </div>
    @endif
</div>
