<div class="space-y-10">
    @foreach($grouped as $municipality => $barangays)
        <div>
            {{-- Municipality header --}}
            <div class="flex items-center gap-3 mb-4">
                <div class="w-1 h-6 bg-orange-500 rounded-full shrink-0"></div>
                <h3 class="text-base font-bold text-stone-800">{{ $municipality }}</h3>
                <span class="text-xs font-semibold text-orange-600 bg-orange-50 border border-orange-200 px-2.5 py-0.5 rounded-full">
                    {{ $barangays->count() }} {{ Str::plural('barangay', $barangays->count()) }}
                </span>
                <div class="flex-1 h-px bg-stone-200"></div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                @foreach($barangays as $barangay)
                    <a href="{{ route('catalog') }}?barangayId={{ $barangay->id }}"
                       class="bg-white rounded-xl border border-stone-200 px-4 py-3.5 hover:border-orange-400 hover:shadow-md hover:shadow-orange-50 transition-all group">
                        <div class="flex items-start justify-between gap-1 mb-1">
                            <p class="font-semibold text-sm text-stone-800 group-hover:text-orange-600 leading-snug transition-colors">{{ $barangay->name }}</p>
                            <svg class="w-3.5 h-3.5 text-stone-300 group-hover:text-orange-400 shrink-0 mt-0.5 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                        @if($barangay->products_count > 0)
                            <span class="inline-block text-xs font-semibold text-orange-600 bg-orange-50 border border-orange-200 px-2 py-0.5 rounded-full">
                                {{ $barangay->products_count }} {{ Str::plural('product', $barangay->products_count) }}
                            </span>
                        @else
                            <p class="text-xs text-stone-400">No products yet</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
