{{-- ID verification on the buyer's Settings and the seller's profile (IdVerificationCard). --}}
@php
    $status = $user->id_verification_status;
    $state = match (true) {
        $status === 'verified' => 'verified',
        $status === 'rejected' => 'rejected',
        \App\Livewire\IdVerificationCard::needsSubmission($user) => 'missing',
        default => 'pending',
    };
    // Full class names (Tailwind only sees whole words in the source).
    [$iconClass, $pillClass] = [
        'verified' => ['bg-success-100 text-success-700', 'bg-success-100 text-success-800'],
        'rejected' => ['bg-danger-100 text-danger-700', 'bg-danger-100 text-danger-800'],
        'missing' => ['bg-warning-100 text-warning-800', 'bg-warning-100 text-warning-900'],
        'pending' => ['bg-warning-100 text-warning-800', 'bg-warning-100 text-warning-900'],
    ][$state];
    $onFile = [
        ['label' => __('idverify.front'), 'ok' => (bool) $user->id_document_path],
        ['label' => __('idverify.back'), 'ok' => (bool) $user->id_document_back_path],
        ['label' => __('idverify.selfie'), 'ok' => (bool) $user->selfie_path],
    ];
@endphp
<div id="id-verification" class="scroll-mt-24 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden" data-id-verification="{{ $state }}">
    <div class="flex items-center gap-3 px-5 py-4 bg-stone-50 border-b border-stone-100">
        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $iconClass }}" aria-hidden="true">
            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
        </span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <h3 class="text-sm font-bold text-stone-800">{{ __('idverify.title') }}</h3>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $pillClass }}" data-id-status>{{ __('idverify.status_' . $state) }}</span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('idverify.subtitle') }}</p>
        </div>
    </div>

    <div class="p-5 space-y-4">
        {{-- What the status means for them --}}
        @if($state === 'verified')
            <p class="flex items-start gap-2 rounded-xl bg-success-50 px-3 py-2.5 text-sm text-success-800">
                <span aria-hidden="true">✅</span>
                <span>{{ __('idverify.verified_body') }}@if($user->id_verified_at) · {{ $user->id_verified_at->translatedFormat('M j, Y') }}@endif</span>
            </p>
        @elseif($state === 'rejected')
            <div class="rounded-xl bg-danger-50 border border-danger-200 px-3 py-2.5 text-sm text-danger-800">
                <p class="font-semibold">{{ __('idverify.rejected_body') }}</p>
                @if($user->id_rejection_reason)<p class="mt-1">“{{ $user->id_rejection_reason }}”</p>@endif
            </div>
        @elseif($state === 'missing')
            <p class="flex items-start gap-2 rounded-xl bg-warning-50 px-3 py-2.5 text-sm text-warning-900">
                <span aria-hidden="true">🪪</span><span>{{ __('idverify.missing_body') }}</span>
            </p>
        @else
            <p class="flex items-start gap-2 rounded-xl bg-warning-50 px-3 py-2.5 text-sm text-warning-900">
                <span aria-hidden="true">⏳</span><span>{{ __('idverify.pending_body') }}</span>
            </p>
        @endif

        {{-- On file (not needed once verified) --}}
        @if($state !== 'verified')
        <ul class="grid grid-cols-3 gap-2 text-center">
            @foreach($onFile as $item)
                <li class="rounded-xl border px-2 py-2.5 {{ $item['ok'] ? 'border-success-200 bg-success-50/60' : 'border-stone-200 bg-stone-50' }}">
                    <span class="block text-base {{ $item['ok'] ? 'text-success-600' : 'text-stone-300' }}" aria-hidden="true">{{ $item['ok'] ? '✓' : '○' }}</span>
                    <span class="block text-[11px] font-medium {{ $item['ok'] ? 'text-success-800' : 'text-stone-500' }} leading-tight">{{ $item['label'] }}</span>
                    <span class="sr-only">{{ $item['ok'] ? __('idverify.on_file') : __('idverify.not_on_file') }}</span>
                </li>
            @endforeach
        </ul>
        @endif

        @if(! $editing && $state === 'pending')
            <x-ui.button variant="neutral" block wire:click="startEditing">{{ __('idverify.update_button') }}</x-ui.button>
        @endif

        @if($editing && $state !== 'verified')
            <form wire:submit="submit" class="space-y-4 pt-1" data-id-form>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-ui.input as="select" wire:model="id_type" :label="__('idverify.id_type')" :error="$errors->first('id_type')" required>
                        <option value="">{{ __('idverify.choose_id') }}</option>
                        @foreach($idTypes as $value => $label)
                            <option value="{{ $value }}">{{ __('auth.id_type_' . $value) }}</option>
                        @endforeach
                    </x-ui.input>
                    <x-ui.input wire:model="id_number" :label="__('idverify.id_number')" :hint="__('idverify.id_number_hint')" autocapitalize="characters" :error="$errors->first('id_number')" required />
                </div>

                @foreach([
                    ['field' => 'id_document', 'label' => __('idverify.front'), 'accept' => 'image/jpeg,image/png', 'hint' => __('idverify.front_hint'), 'has' => (bool) $user->id_document_path],
                    ['field' => 'id_document_back', 'label' => __('idverify.back'), 'accept' => 'image/jpeg,image/png,application/pdf', 'hint' => __('idverify.back_hint'), 'has' => (bool) $user->id_document_back_path],
                ] as $doc)
                    <div>
                        <p class="text-sm font-medium text-stone-700 mb-1.5">{{ $doc['label'] }} @unless($doc['has'])<span class="text-brand-500">*</span>@endunless</p>
                        <label class="flex items-center gap-3 min-h-[56px] rounded-xl border-2 border-dashed px-4 py-3 cursor-pointer transition-colors duration-150
                                      {{ $errors->has($doc['field']) ? 'border-danger-300 bg-danger-50' : ($this->{$doc['field']} ? 'border-success-300 bg-success-50' : 'border-stone-300 bg-stone-50 hover:border-brand-400 hover:bg-brand-50') }}">
                            <span class="w-9 h-9 rounded-lg bg-white border border-stone-200 flex items-center justify-center shrink-0" aria-hidden="true">
                                <span wire:loading.remove wire:target="{{ $doc['field'] }}">{{ $this->{$doc['field']} ? '✓' : '⬆' }}</span>
                                <span wire:loading wire:target="{{ $doc['field'] }}" class="w-4 h-4 rounded-full border-2 border-brand-500 border-t-transparent animate-spin"></span>
                            </span>
                            <span class="flex-1 min-w-0 text-sm truncate {{ $this->{$doc['field']} ? 'text-success-800 font-medium' : 'text-stone-500' }}">
                                {{ $this->{$doc['field']} ? $this->{$doc['field']}->getClientOriginalName() : ($doc['has'] ? __('idverify.replace') : __('idverify.choose_photo')) }}
                            </span>
                            <input type="file" wire:model="{{ $doc['field'] }}" accept="{{ $doc['accept'] }}" class="sr-only">
                        </label>
                        <p class="text-[11px] text-stone-400 mt-1">{{ $doc['hint'] }}@if($doc['has']) · {{ __('idverify.keep_hint') }}@endif</p>
                        @error($doc['field']) <p class="mt-1 text-xs font-medium text-danger-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                {{-- Selfie: only through the live face scan (leave it to keep the one on file). --}}
                <div>
                    <p class="text-sm font-medium text-stone-700 mb-1.5">{{ __('idverify.selfie') }} @unless($user->selfie_path)<span class="text-brand-500">*</span>@endunless</p>
                    <x-face-scan :required="false" :wire="['selfie' => 'selfie', 'frames' => 'liveness_frames', 'result' => 'liveness_result', 'consent' => 'face_scan_consent']" />
                    @if($user->selfie_path)<p class="text-[11px] text-stone-400 mt-1">{{ __('idverify.selfie_keep_hint') }}</p>@endif
                    @error('selfie') <p class="mt-1 text-xs font-medium text-danger-600" role="alert">{{ $message }}</p> @enderror
                    @error('liveness_frames') <p class="mt-1 text-xs font-medium text-danger-600" role="alert">{{ $message }}</p> @enderror
                </div>

                <p class="flex items-start gap-2 rounded-xl bg-stone-50 px-3 py-2.5 text-xs text-stone-500">
                    <span aria-hidden="true">🔒</span> {{ __('idverify.privacy') }}
                </p>

                <div class="flex flex-col-reverse sm:flex-row gap-2">
                    @if($state === 'pending')
                        <x-ui.button variant="ghost" wire:click="cancel" class="sm:w-auto">{{ __('idverify.cancel') }}</x-ui.button>
                    @endif
                    <x-ui.button type="submit" target="submit" block>{{ __('idverify.submit') }}</x-ui.button>
                </div>
            </form>
        @endif
    </div>
</div>
