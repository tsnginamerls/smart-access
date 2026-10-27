@php
    $tone = ['match' => 'success', 'mismatch' => 'danger', 'no_face' => 'warning', 'unchecked' => 'neutral'][$user->face_match_status] ?? 'neutral';
    $label = [
        'match' => 'Same person',
        'mismatch' => 'Does NOT look like the same person',
        'no_face' => 'No face found in one of the photos',
        'unchecked' => 'Could not be checked automatically',
    ][$user->face_match_status] ?? 'Not checked yet';
    $autoRun = $canCompare && $user->face_match_source !== 'admin';
@endphp

<div class="px-6 pt-5 pb-4 space-y-4"
     x-data="{
        running: false, error: '',
        async run() {
            if (this.running) return;
            this.running = true; this.error = '';
            try {
                const r = await window.smFaceMatch.compareFaces(@js($idUrl), @js($selfieUrl));
                await $wire.saveFaceResult(r.status, r.score, r.descriptor);
            } catch (e) {
                this.error = 'Automatic face check unavailable (' + (e?.message || 'error') + '). Compare the photos by eye.';
            }
            this.running = false;
        }
     }"
     @if($autoRun) x-init="$nextTick(() => run())" @endif>

    <div>
        <div class="flex items-center justify-between gap-3 mb-2">
            <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest">Identity check · face recognition</p>
            @if($canCompare)
                <button type="button" @click="run()" :disabled="running"
                        class="min-h-[36px] px-3 rounded-xl border border-stone-200 text-xs font-semibold text-stone-600 hover:bg-stone-50 disabled:opacity-60">
                    <span x-show="!running">{{ $user->face_match_source === 'admin' ? 'Run again' : 'Run face check' }}</span>
                    <span x-show="running" x-cloak>Checking…</span>
                </button>
            @endif
        </div>

        <div class="rounded-xl border p-3 flex items-start gap-3
                    {{ ['success' => 'border-success-200 bg-success-50', 'danger' => 'border-danger-200 bg-danger-50', 'warning' => 'border-warning-200 bg-warning-50', 'neutral' => 'border-stone-200 bg-stone-50'][$tone] }}">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-bold text-stone-800">
                    <span x-show="running" x-cloak class="inline-block w-3.5 h-3.5 mr-1 border-2 border-current border-t-transparent rounded-full animate-spin align-[-2px]"></span>
                    {{ $label }}
                    @if($user->face_match_score !== null)
                        <span class="font-semibold text-stone-600">· {{ number_format($user->face_match_score, 1) }}% match</span>
                    @endif
                </p>
                <p class="text-xs text-stone-600 mt-0.5">
                    @if($user->face_checked_at)
                        {{ $user->face_match_source === 'admin' ? 'Checked on the stored photos' : 'Result from the registration page (not trusted until you run it here)' }}
                        · {{ $user->face_checked_at->format('M j, Y g:i A') }}
                    @elseif(! $canCompare)
                        The ID or selfie isn't an image (e.g. a PDF) — compare them by eye below.
                    @else
                        Runs automatically when you open this review.
                    @endif
                </p>
                <p x-show="error" x-cloak x-text="error" class="text-xs text-danger-700 mt-1"></p>
            </div>
        </div>
        <div class="mt-2 flex items-center gap-2 text-xs">
            @if($user->liveness_status === 'passed')
                <x-ui.badge tone="success" size="xs">Live face scan passed</x-ui.badge>
                <span class="text-stone-500">blinked and turned both ways on camera at sign-up · {{ $user->liveness_checked_at?->format('M j, Y g:i A') }}</span>
            @elseif($user->liveness_status === 'not_done')
                <x-ui.badge tone="warning" size="xs">No live face scan</x-ui.badge>
                <span class="text-stone-500">the selfie was uploaded, not taken by the live scan — make sure it isn't a photo of a photo</span>
            @else
                <x-ui.badge tone="neutral" size="xs">Live scan: n/a</x-ui.badge>
                <span class="text-stone-500">registered before the live face scan existed</span>
            @endif
        </div>
        <p class="text-[11px] text-stone-400 mt-1.5">face-api.js compares the face on the ID (front) with the selfie (same person if the faces' distance ≤ 0.6). It's evidence for your review — always look at the photos yourself.</p>
    </div>

    @if($flags->isNotEmpty() || $matchedBy->isNotEmpty())
        <div>
            <div class="flex items-center justify-between gap-3 mb-2">
                <p class="text-[11px] font-bold text-danger-600 uppercase tracking-widest">Possible duplicate accounts</p>
                <button type="button" wire:click="rescan" class="min-h-[36px] px-3 rounded-xl border border-stone-200 text-xs font-semibold text-stone-600 hover:bg-stone-50">Re-scan</button>
            </div>
            <ul class="space-y-2">
                @foreach($flags as $flag)
                    <li class="rounded-xl border border-danger-200 bg-danger-50 p-3 text-xs">
                        <p class="font-bold text-danger-800">{{ $flag->label() }}{{ $flag->score !== null ? ' · ' . number_format($flag->score, 0) . '%' : '' }}</p>
                        <p class="text-stone-700 mt-0.5">
                            Matches <strong>{{ $flag->matchedUser?->name ?? 'a deleted account' }}</strong>
                            (#{{ $flag->matched_user_id }}{{ $flag->matchedUser?->seller?->business_name ? ', ' . $flag->matchedUser->seller->business_name : '' }}{{ $flag->matchedUser?->trashed() ? ', removed' : '' }})
                            · {{ $flag->matchedUser?->phone }} · joined {{ $flag->matchedUser?->created_at?->format('M j, Y') }}
                        </p>
                        <div class="flex gap-2 mt-2">
                            <button type="button" wire:click="resolveFlag({{ $flag->id }})" class="min-h-[36px] px-3 rounded-xl bg-white border border-stone-200 font-semibold text-stone-700">Not a duplicate</button>
                            <button type="button" wire:click="$dispatch('moderate-account', { userId: {{ $user->id }}, action: 'remove' })" class="min-h-[36px] px-3 rounded-xl bg-white border border-danger-200 font-semibold text-danger-700">Moderate…</button>
                        </div>
                    </li>
                @endforeach
                @foreach($matchedBy as $flag)
                    <li class="rounded-xl border border-warning-200 bg-warning-50 p-3 text-xs text-stone-700">
                        <strong>{{ $flag->label() }}</strong> — a newer account, <strong>{{ $flag->user?->name }}</strong> (#{{ $flag->user_id }}), matches this one. Review it on its own page.
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="text-xs text-success-700">✓ No possible duplicate accounts found (ID number, ID photo, selfie, face, name + town, stall name).</p>
    @endif
</div>
