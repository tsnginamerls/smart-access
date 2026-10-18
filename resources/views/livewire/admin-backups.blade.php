<div class="space-y-6">

    {{-- About / how it works --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-brand-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7c0-1.657 3.582-3 8-3s8 1.343 8 3-3.582 3-8 3-8-1.343-8-3zm0 0v10c0 1.657 3.582 3 8 3s8-1.343 8-3V7m-16 5c0 1.657 3.582 3 8 3s8-1.343 8-3"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">Database Backups</h3>
                <p class="text-xs text-stone-400">A snapshot of every table's data, ready to restore</p>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <p class="text-sm text-stone-600 leading-relaxed">
                Each backup is a data-only SQL file — an <code class="bg-stone-100 px-1.5 py-0.5 rounded text-xs">INSERT</code> statement for every row in every table, skipping session/cache/queue tables that hold no real data.
                The database <em>schema</em> isn't included since it's already fully reproducible from the app's own migrations.
            </p>
            <div class="bg-stone-50 border border-stone-200 rounded-xl p-4">
                <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide mb-2">To restore</p>
                <ol class="text-xs text-stone-600 space-y-1 list-decimal list-inside">
                    <li>Point the app at a fresh, empty database</li>
                    <li>Run <code class="bg-white border border-stone-200 px-1.5 py-0.5 rounded">php artisan migrate --force</code> to recreate the schema</li>
                    <li>Load the downloaded file into that database (e.g. <code class="bg-white border border-stone-200 px-1.5 py-0.5 rounded">psql $DATABASE_URL &lt; backup.sql</code>)</li>
                </ol>
            </div>

            {{-- Automatic nightly backups (backup:run, routes/console.php) --}}
            <div class="bg-info-50 border border-info-200 rounded-xl p-4 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-info-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-xs text-info-700 leading-relaxed">
                    <strong>Automatic backup every night at 2:00 AM.</strong> The {{ $keep }} newest backups are kept; older ones are removed automatically. You can still create one any time below.
                </p>
            </div>

            @if($persistent)
                <div class="bg-success-50 border border-success-200 rounded-xl p-4 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-success-500 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <p class="text-xs text-success-700 leading-relaxed">
                        <strong>Backups are kept safely.</strong> They are stored on persistent storage ({{ $diskLabel === 'local' ? 'the server storage volume' : $diskLabel }}), so they survive restarts and redeploys. Download a copy now and then to keep one off the server too.
                    </p>
                </div>
            @else
                <div class="bg-danger-50 border border-danger-200 rounded-xl p-4 flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-danger-500 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <p class="text-xs text-danger-700 leading-relaxed">
                        <strong>Backups created here will be lost on the next restart.</strong> This server's storage isn't persistent — attach a volume at <code class="bg-white border border-danger-200 px-1 rounded">/var/www/html/storage/app</code> (Railway) or set up Cloudflare R2, and download every backup right after creating it until then.
                    </p>
                </div>
            @endif

            <button wire:click="createBackup" wire:loading.attr="disabled" wire:target="createBackup"
                    wire:confirm="Create a new backup now? This reads every row in the database and may take a few seconds."
                    class="inline-flex items-center gap-2 bg-brand-600 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-brand-700 active:scale-95 transition-all disabled:opacity-60">
                <span wire:loading.remove wire:target="createBackup" class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Create Backup Now
                </span>
                <span wire:loading wire:target="createBackup" class="inline-flex items-center gap-2">
                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    Backing up…
                </span>
            </button>
        </div>
    </div>

    {{-- Existing backups --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-stone-800">Backup History</h3>
            @if($backups->isNotEmpty())
                <span class="text-xs font-semibold bg-stone-100 text-stone-600 rounded-full px-2.5 py-1">{{ $backups->count() }} {{ Str::plural('file', $backups->count()) }}</span>
            @endif
        </div>

        @if($backups->isEmpty())
            <div class="py-14 text-center">
                <div class="w-12 h-12 rounded-full bg-stone-100 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 7c0-1.657 3.582-3 8-3s8 1.343 8 3-3.582 3-8 3-8-1.343-8-3zm0 0v10c0 1.657 3.582 3 8 3s8-1.343 8-3V7m-16 5c0 1.657 3.582 3 8 3s8-1.343 8-3"/></svg>
                </div>
                <p class="text-sm font-semibold text-stone-600">No backups yet</p>
                <p class="text-xs text-stone-400 mt-1">Create your first one above.</p>
            </div>
        @else
            <div class="divide-y divide-stone-100">
                @foreach($backups as $backup)
                    <div class="px-6 py-3.5 flex items-center gap-3 hover:bg-stone-50/70 transition-colors">
                        <div class="w-9 h-9 rounded-lg bg-brand-50 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800 font-mono truncate">{{ $backup['filename'] }}</p>
                            <p class="text-xs text-stone-400 mt-0.5">{{ $backup['created_at']->format('M d, Y g:i A') }} · {{ number_format($backup['size'] / 1024, 1) }} KB</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('admin.backups.download', $backup['filename']) }}"
                               class="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 bg-white border border-stone-200 text-stone-600 font-semibold rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                Download
                            </a>
                            <button wire:click="deleteBackup('{{ $backup['filename'] }}')"
                                    wire:confirm="Delete this backup? This can't be undone."
                                    wire:loading.attr="disabled" wire:target="deleteBackup('{{ $backup['filename'] }}')"
                                    class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-xl border border-danger-200 text-danger-600 font-medium hover:bg-danger-50 transition-all disabled:opacity-60">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                Delete
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</div>
