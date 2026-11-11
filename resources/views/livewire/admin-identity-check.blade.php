@php
    $tone = ['match' => 'success', 'mismatch' => 'danger', 'no_face' => 'warning', 'unchecked' => 'neutral'][$user->face_match_status] ?? 'neutral';
    $label = [
        'match' => 'Same person',
        'mismatch' => 'Does NOT look like the same person',
        'no_face' => 'No face found in one of the photos',
        'unchecked' => 'Could not be checked automatically',
    ][$user->face_match_status] ?? 'Not checked yet';
    $autoRun = $canCompare && $user->face_match_source !== 'admin';
    $idReadable = $idUrl && in_array(strtolower(pathinfo((string) $user->id_document_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    $idAutoRun = $idReadable && $user->id_ocr_source !== 'admin';
    $idLabels = [
        'match' => ['matches the ID', 'success'],
        'mismatch' => ['does NOT match the ID', 'danger'],
        'unreadable' => ['could not be read from the photo', 'warning'],
        'unchecked' => ['not checked automatically', 'neutral'],
    ];
@endphp

<div class="px-6 pt-5 pb-4 space-y-4"
     x-data="{
        idRunning: false, idError: '', idSeen: [],
        async runId() {
            if (this.idRunning) return;
            this.idRunning = true; this.idError = '';
            try {
                const { text } = await window.smIdCheck.readIdText(@js($idUrl));
                const n = window.smIdCheck.checkIdNumber(@js((string) $user->id_number), text);
                const m = window.smIdCheck.checkName(@js((string) $user->name), text);
                this.idSeen = n.candidates;
                await $wire.saveIdResult(n.status === 'too_short' ? 'unchecked' : n.status, m.status);
            } catch (e) {
                this.idError = 'Automatic ID reading unavailable (' + (e?.message || 'error') + '). Compare the number and name by eye.';
            }
            this.idRunning = false;
        },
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
     x-init="$nextTick(() => { {{ $autoRun ? 'run();' : '' }} {{ $idAutoRun ? 'runId();' : '' }} })">

    {{-- ID details check: the typed ID number and name against the ID photo --}}
    <div>
        <div class="flex items-center justify-between gap-3 mb-2">
            <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest">Identity check · ID details (number &amp; name)</p>
            @if($idReadable)
                <button type="button" @click="runId()" :disabled="idRunning"
                        class="min-h-[36px] px-3 rounded-xl border border-stone-200 text-xs font-semibold text-stone-600 hover:bg-stone-50 disabled:opacity-60">
                    <span x-show="!idRunning">{{ $user->id_ocr_source === 'admin' ? 'Read again' : 'Read ID' }}</span>
                    <span x-show="idRunning" x-cloak>Reading…</span>
                </button>
            @endif
        </div>
        @php
            $numberRow = $idLabels[$user->id_ocr_status] ?? ['not checked yet', 'neutral'];
            $nameRow = $idLabels[$user->id_name_status] ?? ['not checked yet', 'neutral'];
        @endphp
        <div class="rounded-xl border p-3 space-y-1.5 text-xs {{ in_array('danger', [$numberRow[1], $nameRow[1]], true) ? 'border-danger-200 bg-danger-50' : ($numberRow[1] === 'success' ? 'border-success-200 bg-success-50' : 'border-stone-200 bg-stone-50') }}">
            <p class="flex flex-wrap items-center gap-2">
                <x-ui.badge :tone="$numberRow[1]" size="xs">ID number {{ $numberRow[0] }}</x-ui.badge>
                <span class="font-mono text-stone-700">{{ $user->id_number ?? '—' }}</span>
            </p>
            <p class="flex flex-wrap items-center gap-2">
                <x-ui.badge :tone="$nameRow[1]" size="xs">Name {{ $nameRow[0] }}</x-ui.badge>
                <span class="text-stone-700">{{ $user->name }}</span>
            </p>
            <p x-show="idSeen.length" x-cloak class="text-stone-600">Number(s) read on the ID: <span class="font-mono" x-text="idSeen.join(' / ')"></span></p>
            <p class="text-stone-500">
                @if($user->id_ocr_checked_at)
                    {{ $user->id_ocr_source === 'admin' ? 'Read from the stored ID photo' : 'Result from the registration page (not trusted until you read it here)' }} · {{ $user->id_ocr_checked_at->format('M j, Y g:i A') }}
                @elseif(! $idReadable)
                    The ID front isn't a photo (e.g. a PDF) — compare the number and name by eye.
                @else
                    Reads automatically when you open this review.
                @endif
            </p>
            <p x-show="idRunning" x-cloak class="text-stone-600">Reading the ID… <span class="inline-block w-3 h-3 border-2 border-current border-t-transparent rounded-full animate-spin align-[-2px]"></span></p>
            <p x-show="idError" x-cloak x-text="idError" class="text-danger-700"></p>
        </div>
    </div>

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
        @php
            $scan = $user->selfie_liveness_meta ?? [];
            $stepNames = ['blink' => 'blink', 'left' => 'turn left', 'right' => 'turn right', 'smile' => 'smile'];
            $stepsDone = collect($scan['passed'] ?? [])->map(fn ($s) => $stepNames[$s] ?? $s)->implode(', ');
            $frames = $user->selfie_liveness_frames ?? [];
        @endphp
        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
            @if($user->liveness_status === 'passed')
                <x-ui.badge tone="success" size="xs">Live face scan passed</x-ui.badge>
                <span class="text-stone-500">
                    {{ $stepsDone !== '' ? 'did: ' . $stepsDone . ' (random), then the selfie was taken' : 'blinked and turned on camera' }}
                    · {{ $user->liveness_checked_at?->format('M j, Y g:i A') }}
                </span>
            @elseif($user->liveness_status === 'not_done')
                <x-ui.badge tone="warning" size="xs">Uploaded photo — no live scan</x-ui.badge>
                <span class="text-stone-500">the selfie was uploaded, not taken by the live scan — make sure it isn't a photo of a photo</span>
            @else
                <x-ui.badge tone="neutral" size="xs">Live scan: n/a</x-ui.badge>
                <span class="text-stone-500">registered before the live face scan existed</span>
            @endif
        </div>
        @if($frames)
            <div class="mt-2">
                <p class="text-[11px] font-semibold text-stone-500 mb-1">Photos taken during the scan (one per step):</p>
                <div class="flex gap-2">
                    @foreach($frames as $i => $path)
                        <a href="{{ route('admin.users.liveness-frame', [$user, $i]) }}" target="_blank" rel="noopener"
                           class="block w-16 h-20 rounded-xl overflow-hidden border border-stone-200 bg-stone-100">
                            <img src="{{ route('admin.users.liveness-frame', [$user, $i]) }}" alt="Scan step {{ $i + 1 }}" loading="lazy" decoding="async" class="w-full h-full object-cover -scale-x-100">
                        </a>
                    @endforeach
                </div>
            </div>
        @elseif(! empty($scan['frames_deleted_at']))
            <p class="mt-2 text-[11px] text-stone-400">Scan step photos were deleted {{ \Illuminate\Support\Carbon::parse($scan['frames_deleted_at'])->format('M j, Y') }} (kept 90 days after approval).</p>
        @endif
        @if(! empty($scan))
            <p class="mt-1 text-[11px] text-stone-400">
                Reported by the registrant's browser (can be faked — evidence, not proof){{ ! empty($scan['client']) ? ' · ' . \Illuminate\Support\Str::limit($scan['client'], 70) : '' }}
            </p>
        @endif
        <p class="mt-2 text-xs font-semibold text-stone-700">👁️ Compare the face with the ID photo before approving.</p>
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
                            Matches
                            @if($flag->matchedUser)
                                <a href="{{ $flag->matchedUser->adminReviewUrl() }}" target="_blank" class="font-bold text-brand-700 underline">{{ $flag->matchedUser->name }}</a>
                            @else
                                <strong>a deleted account</strong>
                            @endif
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
                        <strong>{{ $flag->label() }}</strong> — a newer account,
                        @if($flag->user)
                            <a href="{{ $flag->user->adminReviewUrl() }}" target="_blank" class="font-bold text-brand-700 underline">{{ $flag->user->name }}</a>
                        @else
                            <strong>a removed account</strong>
                        @endif
                        (#{{ $flag->user_id }}), matches this one. Review it on its own page.
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="text-xs text-success-700">✓ No possible duplicate accounts found (ID number, ID photo, selfie, face, name + town, stall name).</p>
    @endif
</div>
