<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
    @foreach($barangays as $barangay)
        <button wire:click="select({{ $barangay->id }})"
                class="rounded-xl border px-4 py-3 text-left transition-all
                       {{ $selected === $barangay->id
                           ? 'bg-orange-600 text-white border-orange-600'
                           : 'bg-white border-stone-200 hover:border-orange-400 text-stone-700' }}">
            <p class="font-semibold text-sm truncate">{{ $barangay->name }}</p>
            <p class="text-xs mt-0.5 {{ $selected === $barangay->id ? 'text-orange-100' : 'text-stone-400' }}">
                {{ $barangay->products_count }} {{ Str::plural('product', $barangay->products_count) }}
            </p>
        </button>
    @endforeach

    @if($selectedBarangay)
        <div class="col-span-full mt-4 bg-orange-50 border border-orange-200 rounded-2xl p-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-stone-800">{{ $selectedBarangay->name }}</h3>
                <a href="{{ route('catalog') }}?barangay_id={{ $selectedBarangay->id }}"
                   class="text-sm text-orange-600 hover:underline">View all →</a>
            </div>
            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                @foreach($selectedBarangay->products->take(5) as $product)
                    <a href="{{ route('products.show', $product) }}" class="block">
                        @if($product->thumbnail)
                            <img src="{{ asset('storage/' . $product->thumbnail) }}" class="rounded-lg aspect-square object-cover w-full" loading="lazy" decoding="async">
                        @else
                            <div class="rounded-lg aspect-square bg-white border border-orange-100 flex items-center justify-center text-2xl">🛒</div>
                        @endif
                        <p class="text-xs text-stone-700 mt-1 truncate">{{ $product->name_en }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
