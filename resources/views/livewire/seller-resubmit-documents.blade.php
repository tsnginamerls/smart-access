<div class="bg-white border border-stone-200 rounded-2xl p-5 text-left mb-6">
    <p class="font-bold text-stone-800 text-sm mb-1">{{ __('seller.resubmit_heading') }}</p>
    <p class="text-xs text-stone-500 mb-4 leading-relaxed">{{ __('seller.resubmit_subtext') }}</p>

    <form wire:submit="resubmit" class="space-y-4">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                    {{ __('seller.resubmit_id_type') }} <span class="text-brand-500">*</span>
                </label>
                <select wire:model="id_type"
                        class="w-full border {{ $errors->has('id_type') ? 'border-danger-400 bg-danger-50' : 'border-stone-300 bg-white' }} rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent transition-all">
                    <option value="">{{ __('seller.resubmit_select_id') }}</option>
                    @foreach($idTypes as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('id_type') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                    {{ __('seller.resubmit_id_number') }} <span class="text-brand-500">*</span>
                </label>
                <input wire:model="id_number" type="text"
                       class="w-full border {{ $errors->has('id_number') ? 'border-danger-400 bg-danger-50' : 'border-stone-300 bg-white' }} rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent transition-all">
                @error('id_number') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>
        </div>

        @foreach([
            ['name' => 'id_document', 'label' => __('seller.resubmit_id_document'), 'required' => true],
            ['name' => 'id_document_back', 'label' => __('seller.resubmit_id_document_back'), 'required' => true],
            ['name' => 'dti_cert', 'label' => __('seller.resubmit_dti'), 'required' => true],
            ['name' => 'sanitary_permit', 'label' => __('seller.resubmit_sanitary'), 'required' => true],
            ['name' => 'barangay_clearance', 'label' => __('seller.resubmit_barangay'), 'required' => true],
        ] as $doc)
            <div>
                <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                    {{ $doc['label'] }} @if($doc['required'])<span class="text-brand-500">*</span>@endif
                </label>
                <label class="flex items-center gap-3 border-2 border-dashed {{ $errors->has($doc['name']) ? 'border-danger-300 bg-danger-50' : 'border-stone-300 bg-stone-50' }} hover:border-brand-400 hover:bg-brand-50 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                    <div class="w-8 h-8 bg-white rounded-lg border border-stone-200 flex items-center justify-center shrink-0 group-hover:border-brand-300">
                        <svg class="w-4 h-4 text-stone-400 group-hover:text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-stone-500 group-hover:text-brand-600 truncate">
                            @if($this->{$doc['name']})
                                {{ $this->{$doc['name']}->getClientOriginalName() }}
                            @else
                                {{ __('seller.resubmit_click_upload') }}
                            @endif
                        </p>
                    </div>
                    <input type="file" wire:model="{{ $doc['name'] }}" accept="image/*,application/pdf" class="sr-only">
                </label>
                <p class="text-[11px] text-stone-400 mt-1">{{ __('seller.resubmit_file_hint') }}</p>
                @error($doc['name']) <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
            </div>
        @endforeach

        {{-- New selfie: only through the live face scan (leave it to keep the one on file). --}}
        <div>
            <p class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                {{ __('seller.resubmit_selfie') }} @unless(auth()->user()->selfie_path)<span class="text-brand-500">*</span>@endunless
            </p>
            <x-face-scan :required="false" :wire="['selfie' => 'selfie', 'frames' => 'liveness_frames', 'result' => 'liveness_result', 'consent' => 'face_scan_consent']" />
            @error('selfie') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="resubmit"
                class="w-full bg-brand-600 text-white font-semibold py-2.5 rounded-xl text-sm hover:bg-brand-700 active:scale-[0.98] transition-all disabled:opacity-60">
            <span wire:loading.remove wire:target="resubmit">{{ __('seller.resubmit_button') }}</span>
            <span wire:loading wire:target="resubmit">{{ __('seller.resubmit_submitting') }}</span>
        </button>
    </form>
</div>
