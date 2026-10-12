{{--
    Loading placeholder using the site's .shimmer sweep (app.css).
    variant: line | text (3 lines) | card | list-item | product (grid card)
    `count` repeats it; `grid` lays the copies out as grid columns (e.g.
    grid="grid-cols-2 md:grid-cols-4"). Hidden from screen readers; pair it
    with wire:loading on the parent, e.g.

    <div wire:loading.block wire:target="filter"><x-ui.skeleton variant="list-item" count="3" /></div>
--}}
@props([
    'variant' => 'line',
    'count' => 1,
    'grid' => null,
])

<div {{ $attributes->class($grid ? 'grid gap-3 sm:gap-4 ' . $grid : 'space-y-3') }} aria-hidden="true">
    @for($i = 0; $i < (int) $count; $i++)
        @switch($variant)
            @case('text')
                <div class="space-y-2">
                    <div class="shimmer h-3.5 bg-stone-200 rounded-full w-3/4"></div>
                    <div class="shimmer h-3.5 bg-stone-200 rounded-full w-full"></div>
                    <div class="shimmer h-3.5 bg-stone-200 rounded-full w-1/2"></div>
                </div>
                @break
            @case('card')
                <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 space-y-3">
                    <div class="shimmer h-4 bg-stone-200 rounded-full w-1/3"></div>
                    <div class="shimmer h-3.5 bg-stone-100 rounded-full w-full"></div>
                    <div class="shimmer h-3.5 bg-stone-100 rounded-full w-2/3"></div>
                </div>
                @break
            @case('list-item')
                <div class="bg-white rounded-2xl border border-stone-200 p-4 flex items-center gap-3">
                    <div class="shimmer w-14 h-14 bg-stone-200 rounded-xl shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="shimmer h-3.5 bg-stone-200 rounded-full w-2/3"></div>
                        <div class="shimmer h-3 bg-stone-100 rounded-full w-1/3"></div>
                    </div>
                </div>
                @break
            @case('product')
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                    <div class="shimmer aspect-square bg-stone-200"></div>
                    <div class="p-3 space-y-2">
                        <div class="shimmer h-3.5 bg-stone-200 rounded-full w-3/4"></div>
                        <div class="shimmer h-3.5 bg-stone-100 rounded-full w-1/2"></div>
                    </div>
                </div>
                @break
            @default
                <div class="shimmer h-4 bg-stone-200 rounded-full w-full"></div>
        @endswitch
    @endfor
</div>
