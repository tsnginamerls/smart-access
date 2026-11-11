<div class="space-y-5">
    <div class="grid sm:grid-cols-3 gap-3">
        <x-ui.card padding="sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Current version</p>
            <p class="mt-1 text-xl font-bold text-stone-900 tabular-nums">{{ $currentVersion }}</p>
            <p class="text-xs text-stone-500">Effective {{ $effective->format('M j, Y') }}</p>
        </x-ui.card>
        <x-ui.card padding="sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Approved sellers who accepted it</p>
            <p class="mt-1 text-xl font-bold tabular-nums {{ $acceptance['accepted'] < $acceptance['total'] ? 'text-warning-700' : 'text-success-700' }}">{{ $acceptance['accepted'] }} / {{ $acceptance['total'] }}</p>
            <p class="text-xs text-stone-500">The rest are asked to accept on their next visit.</p>
        </x-ui.card>
        <x-ui.card padding="sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Public page</p>
            <a href="{{ route('terms') }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline min-h-[44px]">Open /terms ↗</a>
        </x-ui.card>
    </div>

    <x-ui.card title="Edit the Seller Terms and Conditions">
        <form wire:submit="publish" class="space-y-4">
            <p class="text-sm text-stone-600">
                Written in Markdown: <code class="bg-stone-100 rounded px-1">## Heading</code> for a section, <code class="bg-stone-100 rounded px-1">- item</code> for a point, <code class="bg-stone-100 rounded px-1">**bold**</code>.
                Cover liability, seller responsibilities, sanctions and compliance with the platform rules.
                These words are filled in from the live settings:
            </p>
            <ul class="grid sm:grid-cols-2 gap-x-6 gap-y-1 text-xs text-stone-600">
                @foreach($placeholders as $key => $meaning)
                    <li><code class="bg-stone-100 rounded px-1 font-semibold">{{ $key }}</code> — {{ $meaning }} (now {{ $fill[$key] }})</li>
                @endforeach
            </ul>

            <div class="grid lg:grid-cols-2 gap-4">
                <x-ui.input as="textarea" rows="18" wire:model="bodyEn" label="English" class="font-mono text-xs" :error="$errors->first('bodyEn')" />
                <x-ui.input as="textarea" rows="18" wire:model="bodyBsy" label="Bisaya (optional — English is shown when empty)" class="font-mono text-xs" :error="$errors->first('bodyBsy')" />
            </div>

            <x-ui.input wire:model="changeNote" label="What changed in this version" placeholder="e.g. Added the rule on expired sanitary permits (section 1)" :error="$errors->first('changeNote')" />

            <x-ui.flash type="warning">Publishing creates a new version. Every seller must read and accept it again before they can use their seller pages.</x-ui.flash>
            <x-ui.button type="submit" target="publish" wire:confirm="Publish a new version? Every seller will have to accept it again.">Publish new version</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card padding="none" class="overflow-hidden">
        <div class="px-5 py-3 border-b border-stone-100">
            <h2 class="text-base font-bold text-stone-800">Version history</h2>
        </div>
        <ul class="divide-y divide-stone-100">
            @forelse($versions as $v)
                <li class="px-5 py-3">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-bold text-stone-900 tabular-nums">{{ $v->version }}</span>
                        @if($loop->first)<x-ui.badge tone="success">Current</x-ui.badge>@endif
                        <span class="text-sm text-stone-600 flex-1 min-w-[12rem]">{{ $v->change_note }}</span>
                        <span class="text-xs text-stone-500">{{ $v->publisher?->name ?? 'Admin' }} · {{ $v->published_at->format('M j, Y g:i A') }}</span>
                        <x-ui.button size="sm" variant="ghost" wire:click="toggleView({{ $v->id }})">{{ $viewing === $v->id ? 'Hide' : 'View text' }}</x-ui.button>
                    </div>
                    @if($viewing === $v->id)
                        <pre class="mt-3 max-h-96 overflow-auto whitespace-pre-wrap rounded-xl bg-stone-50 border border-stone-200 p-4 text-xs text-stone-700">{{ $v->body_en }}</pre>
                    @endif
                </li>
            @empty
                <li class="px-5 py-6 text-sm text-stone-500">No version published from here yet — the built-in text (version {{ config('terms.version') }}) is in use. It is already in the editor above.</li>
            @endforelse
        </ul>
    </x-ui.card>
</div>
