{{-- Peso (₱) in a circle, the money icon on every revenue/spend card.
     Same 24px stroke style as the Heroicons used elsewhere; size and colour
     come from the caller's classes (e.g. class="w-4 h-4 text-orange-500"). --}}
<svg {{ $attributes->merge(['class' => 'w-5 h-5']) }} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10 17V7h2.75a2.75 2.75 0 010 5.5H10M7.5 9h9M7.5 11h9"/>
</svg>
