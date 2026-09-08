<div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6 items-start">

        {{-- ====== LEFT COLUMN ====== --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Site Identity --}}
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-stone-800">Site Identity</h3>
                        <p class="text-xs text-stone-400">Shown in the navbar, sidebar, and footer across the whole site</p>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Site Name <span class="text-orange-500">*</span></label>
                        <input wire:model="site_name" type="text" placeholder="Smart Market"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @error('site_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Tagline</label>
                        <input wire:model="tagline" type="text" placeholder="Surigao del Sur"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        <p class="text-xs text-stone-400 mt-1.5">Shown next to the logo in the storefront navbar (optional).</p>
                        @error('tagline')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button wire:click="save" wire:loading.attr="disabled" wire:target="save,logo"
                        class="bg-orange-600 text-white rounded-xl px-6 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-60 disabled:pointer-events-none">
                    <span wire:loading.remove wire:target="save">Save Settings</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </div>{{-- /LEFT COLUMN --}}

        {{-- ====== RIGHT COLUMN ====== --}}
        <div class="space-y-5 lg:sticky lg:top-6">

            {{-- Logo --}}
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-stone-800">Logo</h3>
                        <p class="text-xs text-stone-400">PNG or SVG, transparent background works best</p>
                    </div>
                </div>
                <div class="p-6 flex flex-col items-center gap-4">

                    {{-- Current / preview logo --}}
                    <div class="relative">
                        @if($logo)
                            <img src="{{ $logo->temporaryUrl() }}" alt="Preview"
                                 class="h-20 w-auto max-w-[200px] object-contain rounded-lg ring-2 ring-orange-400 p-2">
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 text-[10px] bg-orange-500 text-white px-2 py-0.5 rounded-full font-semibold whitespace-nowrap">New preview</span>
                        @elseif($currentLogo)
                            <img src="{{ asset('storage/' . $currentLogo) }}" alt="{{ $site_name }}"
                                 class="h-20 w-auto max-w-[200px] object-contain rounded-lg ring-2 ring-orange-500 p-2">
                        @else
                            <div class="h-20 w-32 rounded-lg bg-stone-100 ring-2 ring-stone-200 flex items-center justify-center">
                                <span class="text-xs text-stone-400 text-center px-2">Using default<br>logo.png</span>
                            </div>
                        @endif
                    </div>

                    {{-- Upload button --}}
                    <div class="w-full space-y-2" wire:loading.class="opacity-50 pointer-events-none" wire:target="logo">
                        <label for="logo-input"
                               class="flex items-center justify-center gap-2 w-full border-2 border-dashed border-stone-300 hover:border-orange-400 hover:bg-orange-50/40 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                            <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span class="text-sm font-medium text-stone-600 group-hover:text-orange-600 transition-colors">
                                {{ $currentLogo || $logo ? 'Change logo' : 'Upload logo' }}
                            </span>
                            <input wire:model="logo" id="logo-input" type="file" accept="image/*" class="sr-only">
                        </label>
                        @error('logo')<p class="text-red-500 text-xs text-center">{{ $message }}</p>@enderror

                        @if($currentLogo)
                            <button wire:click="removeLogo" wire:confirm="Remove the custom logo and revert to the default?"
                                    class="w-full text-center text-xs font-medium text-red-500 hover:text-red-600 transition-colors py-1">
                                Remove custom logo
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>{{-- /RIGHT COLUMN --}}
    </div>
</div>
