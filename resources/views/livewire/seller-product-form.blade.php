<div>
    @if($successMessage)
        <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 mb-5 text-sm flex items-center gap-3">
            <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            {{ $successMessage }}
        </div>
    @endif

    <form wire:submit="save">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6 items-start">

    {{-- LEFT COLUMN: names · details · seasonal --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Section: Product Names --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-stone-800">{{ __('seller.product_names_heading') }}</h3>
                    <p class="text-xs text-stone-400">{{ __('seller.product_names_sub') }}</p>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.name_en_label') }} <span class="text-orange-500">*</span></label>
                    <input wire:model="name_en" type="text" placeholder="{{ __('seller.name_en_placeholder') }}"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('name_en')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.name_fil_label') }}</label>
                        <input wire:model="name_fil" type="text" placeholder="Pangalan sa Filipino"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.name_bisaya_label') }}</label>
                        <input wire:model="name_bisaya" type="text" placeholder="Ngalan sa Bisaya"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    </div>
                </div>
            </div>
        </div>

        {{-- Section: Details --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-stone-800">{{ __('seller.product_details_heading') }}</h3>
                    <p class="text-xs text-stone-400">{{ __('seller.product_details_sub') }}</p>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.category_label') }} <span class="text-orange-500">*</span></label>
                        <select wire:model="category_id"
                                class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
                            <option value="">{{ __('seller.select_category') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name_en }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Optional descriptive attributes — not variants, just plain info shown on the product page (leave blank if not relevant, e.g. for food) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.color_label') }}</label>
                        <input wire:model="color" type="text" placeholder="{{ __('seller.color_placeholder') }}"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @error('color')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.size_label') }}</label>
                        <input wire:model="size" type="text" placeholder="{{ __('seller.size_placeholder') }}"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @error('size')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Toggle: variants or simple price/stock --}}
                <div class="bg-stone-50 border border-stone-200 rounded-xl p-4">
                    <label class="flex items-center gap-3 cursor-pointer select-none">
                        <div class="relative shrink-0">
                            <input wire:model.live="hasVariants" type="checkbox" class="sr-only peer">
                            <div class="w-10 h-6 bg-stone-300 peer-checked:bg-orange-500 rounded-full transition-colors"></div>
                            <div class="absolute top-1 left-1 w-4 h-4 bg-white rounded-full shadow transition-transform peer-checked:translate-x-4"></div>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-stone-800">{{ __('seller.has_variants_label') }}</p>
                            <p class="text-xs text-stone-500">{{ __('seller.has_variants_sub') }}</p>
                        </div>
                    </label>
                </div>

                @if(! $hasVariants)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.price_label') }} <span class="text-orange-500">*</span></label>
                            <input wire:model="price" type="number" step="0.01" min="0" placeholder="0.00"
                                   class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                            @error('price')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.stock_label') }} <span class="text-orange-500">*</span></label>
                            <input wire:model="stock" type="number" min="0" placeholder="0"
                                   class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                            @error('stock')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.min_order_label') }}</label>
                            <input wire:model="min_order" type="number" min="1" placeholder="1"
                                   class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        </div>
                    </div>
                @else
                    {{-- Variants --}}
                    <div>
                        {{-- Column headers (desktop only) --}}
                        <div class="hidden sm:grid sm:grid-cols-12 gap-2 text-xs font-semibold text-stone-500 uppercase tracking-wide px-1 mb-2">
                            <div class="col-span-5">{{ __('seller.variant_label_header') }}</div>
                            <div class="col-span-3">{{ __('seller.variant_price_header') }}</div>
                            <div class="col-span-3">{{ __('seller.variant_stock_header') }}</div>
                            <div class="col-span-1"></div>
                        </div>
                        @foreach($variants as $i => $variant)
                            {{-- Mobile: card layout; Desktop: grid row --}}
                            <div class="mb-3 sm:mb-2 bg-stone-50 sm:bg-transparent border border-stone-200 sm:border-0 rounded-xl sm:rounded-none p-3 sm:p-0">
                                <div class="flex sm:hidden items-center justify-between mb-2">
                                    <span class="text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.variant_n', ['n' => $i + 1]) }}</span>
                                    @if(count($variants) > 1)
                                        <button type="button" wire:click="removeVariantRow({{ $i }})"
                                                class="w-7 h-7 rounded-lg flex items-center justify-center text-stone-400 hover:text-red-500 hover:bg-red-100 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 sm:items-center">
                                    <div class="sm:col-span-5">
                                        <label class="block sm:hidden text-xs font-medium text-stone-500 mb-1">{{ __('seller.variant_label_header') }}</label>
                                        <input wire:model="variants.{{ $i }}.label" type="text" placeholder="{{ __('seller.variant_label_placeholder') }}"
                                               class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                        @error("variants.{$i}.label")<p class="text-red-500 text-xs mt-0.5">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block sm:hidden text-xs font-medium text-stone-500 mb-1">{{ __('seller.variant_price_header') }}</label>
                                        <input wire:model="variants.{{ $i }}.price" type="number" step="0.01" min="0" placeholder="0.00"
                                               class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                        @error("variants.{$i}.price")<p class="text-red-500 text-xs mt-0.5">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block sm:hidden text-xs font-medium text-stone-500 mb-1">{{ __('seller.variant_stock_header') }}</label>
                                        <input wire:model="variants.{{ $i }}.stock" type="number" min="0" placeholder="0"
                                               class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                        @error("variants.{$i}.stock")<p class="text-red-500 text-xs mt-0.5">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="hidden sm:flex sm:col-span-1 justify-center">
                                        @if(count($variants) > 1)
                                            <button type="button" wire:click="removeVariantRow({{ $i }})"
                                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-stone-400 hover:text-red-500 hover:bg-red-50 transition-colors">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <button type="button" wire:click="addVariantRow"
                                class="mt-1 flex items-center gap-2 text-sm text-orange-600 hover:text-orange-700 font-medium transition-colors px-3 py-2 rounded-xl hover:bg-orange-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            {{ __('seller.add_another_variant') }}
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-2">
                        <div class="sm:col-start-3">
                            <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.min_order_label') }}</label>
                            <input wire:model="min_order" type="number" min="1" placeholder="1"
                                   class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        </div>
                    </div>
                @endif

                <div class="pt-1">
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.description_label') }}</label>
                    <textarea wire:model="description_en" rows="3" placeholder="{{ __('seller.description_placeholder') }}"
                              class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('seller.makers_story_label') }}</label>
                    <textarea wire:model="story" rows="2" placeholder="{{ __('seller.makers_story_placeholder') }}"
                              class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent resize-none"></textarea>
                </div>
            </div>
        </div>

        {{-- Section: Harvest Calendar --}}
        @php
            $hMonths = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',
                        7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec'];
            $hSetCount = collect($harvestSchedule)->filter(fn($v) => ($v['availability'] ?? 'none') !== 'none')->count();
        @endphp
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center shrink-0 text-base leading-none">🌾</div>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-stone-800">{{ __('seller.harvest_calendar_heading') }}</h3>
                    <p class="text-xs text-stone-400">{{ __('seller.harvest_calendar_sub') }}</p>
                </div>
                @if($hSetCount > 0)
                    <span class="text-xs font-semibold bg-green-100 text-green-700 px-2.5 py-1 rounded-full">{{ __('seller.months_set', ['count' => $hSetCount]) }}</span>
                @endif
            </div>
            <div class="p-6 space-y-4">

                {{-- How-to tip --}}
                <div class="flex items-start gap-2.5 bg-green-50 border border-green-100 rounded-xl px-4 py-3">
                    <svg class="w-4 h-4 text-green-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    {{-- Cycle shown from the default state (matches cycleHarvestMonth():
                         Not Set → In Season → Limited → Not Set), wrapping only between
                         whole steps; the SMS note sits on its own line. --}}
                    <div class="text-xs text-green-800 leading-relaxed space-y-1.5 min-w-0">
                        <p><strong>{{ __('seller.harvest_tip_tap_each_month') }}</strong></p>
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="px-1.5 py-0.5 bg-stone-200 text-stone-600 rounded font-semibold whitespace-nowrap">{{ __('seller.harvest_not_set') }}</span>
                            <span aria-hidden="true">→</span>
                            <span class="px-1.5 py-0.5 bg-green-200 text-green-800 rounded font-semibold whitespace-nowrap">{{ __('seller.harvest_in_season') }}</span>
                            <span aria-hidden="true">→</span>
                            <span class="px-1.5 py-0.5 bg-amber-200 text-amber-800 rounded font-semibold whitespace-nowrap">{{ __('seller.harvest_limited') }}</span>
                            <span aria-hidden="true">→</span>
                            <span class="px-1.5 py-0.5 bg-stone-200 text-stone-600 rounded font-semibold whitespace-nowrap">{{ __('seller.harvest_not_set') }}</span>
                        </div>
                        <p>{{ __('seller.harvest_tip_sms_alert') }}</p>
                    </div>
                </div>

                {{-- 12-month grid --}}
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                    @foreach($hMonths as $m => $abbr)
                        @php
                            $avail = $harvestSchedule[$m]['availability'] ?? 'none';
                            $isInSeason = $avail === 'in_season';
                            $isLimited  = $avail === 'limited';
                            $isNow      = now()->month === $m;
                        @endphp
                        <button type="button"
                                wire:click="cycleHarvestMonth({{ $m }})"
                                class="relative rounded-xl px-3 py-3 text-center transition-all active:scale-95 border-2 select-none
                                    {{ $isInSeason ? 'bg-green-50 border-green-400 text-green-800' :
                                       ($isLimited  ? 'bg-amber-50 border-amber-400 text-amber-800' :
                                                      'bg-stone-50 border-stone-200 text-stone-400 hover:border-stone-300') }}">
                            @if($isNow)
                                <span class="absolute top-1 right-1.5 w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            @endif
                            <span class="block text-xs font-bold">{{ $abbr }}</span>
                            <span class="block text-[10px] mt-0.5 font-semibold leading-tight">
                                @if($isInSeason) {{ __('seller.harvest_in_season') }}
                                @elseif($isLimited) {{ __('seller.harvest_limited') }}
                                @else — @endif
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Legend --}}
                <div class="flex flex-wrap gap-3 text-xs text-stone-500 pt-1">
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-green-400 inline-block"></span> {{ __('seller.legend_in_season') }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-amber-400 inline-block"></span> {{ __('seller.legend_limited') }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span> {{ __('seller.legend_current_month') }}
                    </span>
                </div>
            </div>
        </div>

    </div>{{-- /LEFT COLUMN --}}

    {{-- RIGHT COLUMN: photos · actions --}}
    <div class="space-y-5 lg:sticky lg:top-6">

        {{-- Section: Photos --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-stone-800">{{ __('seller.product_photos_heading') }}</h3>
                    <p class="text-xs text-stone-400">{{ __('seller.product_photos_sub') }}</p>
                </div>
                @php $totalPhotos = count($existingImages) + count($images); @endphp
                @if($totalPhotos > 0)
                    <span class="text-xs font-semibold bg-orange-100 text-orange-700 px-2.5 py-1 rounded-full">
                        {{ __('seller.photos_count', ['count' => $totalPhotos]) }}
                    </span>
                @endif
            </div>
            <div class="p-6 space-y-4">

                {{-- Existing saved images (edit mode) --}}
                @if(! empty($existingImages))
                    <div>
                        <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide mb-2">{{ __('seller.saved_photos_label') }}</p>
                        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3">
                            @foreach($existingImages as $i => $img)
                                <div class="relative group aspect-square">
                                    <img src="{{ $img['url'] }}" alt="Product photo"
                                         class="w-full h-full object-cover rounded-xl border border-stone-200"
                                         loading="lazy" decoding="async">
                                    @if($i === 0)
                                        <span class="absolute bottom-1.5 left-1.5 text-[10px] bg-orange-500 text-white px-1.5 py-0.5 rounded-full font-semibold leading-none">{{ __('seller.cover_badge') }}</span>
                                    @endif
                                    <button type="button"
                                            wire:click="removeExistingImage({{ $img['id'] }})"
                                            wire:confirm="{{ __('seller.remove_photo_confirm') }}"
                                            class="absolute top-1.5 right-1.5 w-6 h-6 bg-red-500 hover:bg-red-600 text-white rounded-full
                                                   flex items-center justify-center opacity-100 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100 transition-opacity shadow-md"
                                            title="{{ __('seller.remove_tooltip') }}">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Newly selected images (not yet saved) --}}
                @if(! empty($images))
                    <div>
                        <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide mb-2">
                            {{ __('seller.new_photos_label') }} <span class="normal-case font-normal text-stone-400">{{ __('seller.new_photos_saved_hint', ['action' => $productId ? __('seller.save_changes_button') : __('seller.create_product_button')]) }}</span>
                        </p>
                        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3">
                            @foreach($images as $i => $image)
                                <div class="relative group aspect-square">
                                    <img src="{{ $image->temporaryUrl() }}" alt="New photo {{ $i + 1 }}"
                                         class="w-full h-full object-cover rounded-xl border-2 border-orange-300">
                                    @if($i === 0 && empty($existingImages))
                                        <span class="absolute bottom-1.5 left-1.5 text-[10px] bg-orange-500 text-white px-1.5 py-0.5 rounded-full font-semibold leading-none">{{ __('seller.cover_badge') }}</span>
                                    @endif
                                    <span class="absolute top-1.5 left-1.5 text-[10px] bg-black/50 text-white px-1.5 py-0.5 rounded-full font-medium leading-none">{{ __('seller.new_badge') }}</span>
                                    <button type="button"
                                            wire:click="removeImage({{ $i }})"
                                            class="absolute top-1.5 right-1.5 w-6 h-6 bg-red-500 hover:bg-red-600 text-white rounded-full
                                                   flex items-center justify-center opacity-100 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100 transition-opacity shadow-md"
                                            title="{{ __('seller.remove_tooltip') }}">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Upload area --}}
                <div wire:loading.class="opacity-50 pointer-events-none" wire:target="images">
                    <label for="product-images"
                           class="flex flex-col items-center justify-center border-2 border-dashed border-stone-300 rounded-xl p-6 text-center cursor-pointer hover:border-orange-400 hover:bg-orange-50/40 transition-all group">
                        <div class="w-10 h-10 bg-stone-100 group-hover:bg-orange-100 rounded-xl flex items-center justify-center mb-2 transition-colors">
                            <svg class="w-5 h-5 text-stone-400 group-hover:text-orange-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-stone-700 mb-0.5">
                            {{ $totalPhotos > 0 ? __('seller.add_more_photos') : __('seller.click_to_upload_photos') }}
                        </p>
                        <p class="text-xs text-stone-400">{{ __('seller.select_one_or_many') }}</p>
                        <input wire:model="images" id="product-images" type="file" multiple accept="image/*" class="sr-only">
                    </label>
                </div>

                {{-- Upload progress --}}
                <div wire:loading wire:target="images" class="flex items-center gap-2 text-orange-600 text-sm">
                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    {{ __('seller.uploading_photos') }}
                </div>

                @error('images.*')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5 flex flex-col gap-3">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="w-full bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed">
                <svg wire:loading wire:target="save" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <svg wire:loading.remove wire:target="save" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                {{ $productId ? __('seller.save_changes_button') : __('seller.create_product_button') }}
            </button>
            <a href="{{ route('seller.products') }}"
               class="w-full text-center border border-stone-300 text-stone-700 rounded-xl px-5 py-3 font-medium text-sm hover:bg-stone-50 transition-colors">
                {{ __('disputes.cancel') }}
            </a>
        </div>

    </div>{{-- /RIGHT COLUMN --}}
    </div>{{-- /grid --}}
    </form>
</div>
