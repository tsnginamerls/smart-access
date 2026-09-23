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
                <button wire:click="save" wire:loading.attr="disabled" wire:target="save"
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

                    {{-- Current logo --}}
                    <div class="relative">
                        @if($currentLogo)
                            <img src="{{ storage_url($currentLogo) }}" alt="{{ $site_name }}"
                                 class="h-20 w-auto max-w-[200px] object-contain rounded-lg ring-2 ring-orange-500 p-2">
                        @else
                            <div class="h-20 w-32 rounded-lg bg-stone-100 ring-2 ring-stone-200 flex items-center justify-center">
                                <span class="text-xs text-stone-400 text-center px-2">Using default<br>logo.png</span>
                            </div>
                        @endif
                    </div>

                    {{-- Upload — a plain form submit (full page reload on select), not a
                         Livewire upload. See AdminSettingsController::uploadLogo() for why. --}}
                    <form method="POST" action="{{ route('admin.settings.logo.upload') }}" enctype="multipart/form-data" class="w-full space-y-2" id="logo-form">
                        @csrf
                        <label for="logo-input"
                               class="flex items-center justify-center gap-2 w-full border-2 border-dashed border-stone-300 hover:border-orange-400 hover:bg-orange-50/40 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                            <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span class="text-sm font-medium text-stone-600 group-hover:text-orange-600 transition-colors" id="logo-input-label">
                                {{ $currentLogo ? 'Change logo' : 'Upload logo' }}
                            </span>
                            <input name="logo" id="logo-input" type="file" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="sr-only"
                                   onchange="document.getElementById('logo-input-label').textContent='Uploading…'; this.form.submit();">
                        </label>
                    </form>
                    @error('logo')<p class="text-red-500 text-xs text-center -mt-2">{{ $message }}</p>@enderror

                    @if($currentLogo)
                        <button wire:click="removeLogo" wire:confirm="Remove the custom logo and revert to the default?"
                                class="w-full text-center text-xs font-medium text-red-500 hover:text-red-600 transition-colors py-1 -mt-2">
                            Remove custom logo
                        </button>
                    @endif
                </div>
            </div>
        </div>{{-- /RIGHT COLUMN --}}
    </div>

    {{-- ====== Section: General ====== --}}
    <div class="flex items-center gap-3 mt-9 mb-4">
        <h2 class="text-xs font-bold text-stone-400 uppercase tracking-wider shrink-0">General</h2>
        <div class="flex-1 h-px bg-stone-200"></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 lg:gap-6 items-start">
        {{-- Footer & Version --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden h-full flex flex-col">
            <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-stone-800">Footer</h3>
                    <p class="text-xs text-stone-400">Displayed at the bottom of every page</p>
                </div>
            </div>
            <div class="p-6 space-y-4 flex-1 flex flex-col">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Footer Text</label>
                    <input wire:model="footer_text" type="text" placeholder="Smart Market"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    <p class="text-xs text-stone-400 mt-1.5">Leave blank to use the default.</p>
                    @error('footer_text')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-3 cursor-pointer w-fit">
                    <input type="checkbox" wire:model="show_version" class="sr-only peer">
                    <span class="w-10 h-6 bg-stone-200 peer-checked:bg-orange-600 rounded-full relative transition-colors shrink-0">
                        <span class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-sm transition-transform peer-checked:translate-x-4"></span>
                    </span>
                    <span class="text-sm text-stone-600">Show application version in footer</span>
                </label>
                <div class="mt-auto pt-2">
                    <button wire:click="saveFooter" wire:loading.attr="disabled" wire:target="saveFooter"
                            class="bg-orange-600 text-white rounded-xl px-6 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveFooter">Save Footer Settings</span>
                        <span wire:loading wire:target="saveFooter">Saving…</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Date & Time / Timezone --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden h-full flex flex-col">
            <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-stone-800">Date &amp; Time / Timezone</h3>
                    <p class="text-xs text-stone-400">Used for timestamps, dates, and generated PDFs</p>
                </div>
            </div>
            <div class="p-6 space-y-4 flex-1 flex flex-col">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">System Timezone</label>
                    <select wire:model="timezone"
                            class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @foreach($timezones as $tz)
                            <option value="{{ $tz }}">{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    <p class="text-xs text-stone-400 mt-1.5">Current server time: {{ now()->format('F j, Y — g:i A') }} ({{ config('app.timezone') }})</p>
                </div>
                <div class="mt-auto pt-2">
                    <button wire:click="saveTimezone" wire:loading.attr="disabled" wire:target="saveTimezone"
                            class="bg-orange-600 text-white rounded-xl px-6 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveTimezone">Save Timezone</span>
                        <span wire:loading wire:target="saveTimezone">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ====== Section: Security ====== --}}
    <div class="flex items-center gap-3 mt-9 mb-4">
        <h2 class="text-xs font-bold text-stone-400 uppercase tracking-wider shrink-0">Security</h2>
        <div class="flex-1 h-px bg-stone-200"></div>
    </div>

    {{-- ====== Two-Factor Authentication ====== --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-stone-800">Two-Factor Authentication (2FA) via Email</h3>
                    <p class="text-xs text-stone-400">Applies only to Administrator accounts</p>
                </div>
            </div>
            <label class="flex items-center gap-2 cursor-pointer shrink-0">
                <span class="text-xs font-medium text-stone-500">{{ $admin_2fa_enabled ? 'Enabled' : 'Disabled' }}</span>
                <input type="checkbox" wire:model="admin_2fa_enabled" wire:change="saveTwoFactorToggle" class="sr-only peer">
                <span class="w-10 h-6 bg-stone-200 peer-checked:bg-orange-600 rounded-full relative transition-colors shrink-0">
                    <span class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-sm transition-transform peer-checked:translate-x-4"></span>
                </span>
            </label>
        </div>
        <div class="p-6 space-y-5">
            <p class="text-sm text-stone-500 leading-relaxed">
                When enabled, an Administrator must enter a one-time code emailed to their address before gaining
                access. Requires working SMTP settings (below) to actually deliver the code.
            </p>

            <div class="border-t border-stone-100 pt-5">
                <div class="flex items-center justify-between gap-3 mb-2">
                    <div>
                        <p class="text-sm font-semibold text-stone-700">MFA Backup Codes</p>
                        <p class="text-xs text-stone-400">One-time codes you can use instead of the emailed code (mail outage, changed address).</p>
                    </div>
                    <span class="shrink-0 text-xs font-semibold bg-stone-100 text-stone-600 rounded-full px-3 py-1">
                        {{ $backupCodesRemaining }} {{ Str::plural('code', $backupCodesRemaining) }} remaining
                    </span>
                </div>

                @if($freshBackupCodes)
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mt-3">
                        <p class="text-xs font-semibold text-amber-800 mb-2">Save these now — they won't be shown again:</p>
                        <div class="grid grid-cols-2 gap-2 font-mono text-sm text-amber-900">
                            @foreach($freshBackupCodes as $code)
                                <div class="bg-white rounded-lg px-3 py-1.5 text-center border border-amber-200">{{ $code }}</div>
                            @endforeach
                        </div>
                        <button wire:click="dismissBackupCodes" class="text-xs font-medium text-amber-700 hover:text-amber-800 mt-3">
                            I've saved these — dismiss
                        </button>
                    </div>
                @else
                    <button wire:click="regenerateBackupCodes" wire:loading.attr="disabled" wire:target="regenerateBackupCodes"
                            wire:confirm="This replaces any existing backup codes. Continue?"
                            class="text-xs px-3 py-2 border border-stone-300 rounded-lg hover:bg-stone-50 font-medium transition-colors mt-1">
                        <span wire:loading.remove wire:target="regenerateBackupCodes">Regenerate Codes</span>
                        <span wire:loading wire:target="regenerateBackupCodes">Generating…</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- ====== Login Attempt Limiting ====== --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden mt-6">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">Login Attempt Limiting (Brute-Force Protection)</h3>
                <p class="text-xs text-stone-400">After the configured number of consecutive failed attempts for an account, it's temporarily locked out — applies per IP so a single attacker can't lock out an entire shared-IP campus.</p>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Max Failed Attempts</label>
                    <input wire:model="login_max_attempts" type="number" min="3" max="20"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    <p class="text-xs text-stone-400 mt-1.5">Per account, before lockout. 3–20.</p>
                    @error('login_max_attempts')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Lockout Duration (minutes)</label>
                    <input wire:model="login_lockout_minutes" type="number" min="1" max="1440"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    <p class="text-xs text-stone-400 mt-1.5">How long the account/IP stays locked. 1–1440.</p>
                    @error('login_lockout_minutes')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <button wire:click="saveLoginLimits" wire:loading.attr="disabled" wire:target="saveLoginLimits"
                        class="bg-orange-600 text-white rounded-xl px-6 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-60">
                    <span wire:loading.remove wire:target="saveLoginLimits">Save Login Limits</span>
                    <span wire:loading wire:target="saveLoginLimits">Saving…</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ====== Section: Communications ====== --}}
    <div class="flex items-center gap-3 mt-9 mb-4">
        <h2 class="text-xs font-bold text-stone-400 uppercase tracking-wider shrink-0">Communications</h2>
        <div class="flex-1 h-px bg-stone-200"></div>
    </div>

    {{-- ====== Email / SMTP Configuration ====== --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">Email / SMTP Configuration</h3>
                <p class="text-xs text-stone-400">Used for admin 2FA codes and password resets. Leave blank to use the values in the .env file.</p>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">SMTP Host</label>
                    <input wire:model="smtp_host" type="text" placeholder="smtp.gmail.com"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('smtp_host')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Port</label>
                    <input wire:model="smtp_port" type="number" placeholder="587"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('smtp_port')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Username (Email)</label>
                    {{-- autocomplete="off" (+ new-password below) stops the browser from
                         treating this text-field-then-password-field pair as a login form
                         and autofilling a saved credential (e.g. a demo account's password)
                         into these unrelated SMTP config fields. --}}
                    <input wire:model="smtp_username" type="text" placeholder="you@gmail.com" autocomplete="off"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('smtp_username')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">Password / App Password</label>
                    <input wire:model="smtp_password" type="password" placeholder="Leave blank to keep current password" autocomplete="new-password"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('smtp_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">From Address</label>
                    <input wire:model="smtp_from_address" type="email" placeholder="no-reply@smartmarket.ph"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('smtp_from_address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">From Name</label>
                    <input wire:model="smtp_from_name" type="text" placeholder="Smart Market"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('smtp_from_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button wire:click="saveSmtp" wire:loading.attr="disabled" wire:target="saveSmtp"
                        class="bg-orange-600 text-white rounded-xl px-6 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-60">
                    <span wire:loading.remove wire:target="saveSmtp">Save SMTP Settings</span>
                    <span wire:loading wire:target="saveSmtp">Saving…</span>
                </button>
                <button wire:click="sendTestEmail" wire:loading.attr="disabled" wire:target="sendTestEmail"
                        class="text-sm px-4 py-2.5 border border-stone-300 rounded-xl hover:bg-stone-50 font-medium transition-colors">
                    <span wire:loading.remove wire:target="sendTestEmail">Send Test Email</span>
                    <span wire:loading wire:target="sendTestEmail">Sending…</span>
                </button>
                <span class="text-xs text-stone-400">Sends a test message to your own admin email address.</span>
            </div>
        </div>
    </div>

    {{-- ====== Section: Maintenance ====== --}}
    <div class="flex items-center gap-3 mt-9 mb-4">
        <h2 class="text-xs font-bold text-stone-400 uppercase tracking-wider shrink-0">Maintenance</h2>
        <div class="flex-1 h-px bg-stone-200"></div>
    </div>

    {{-- ====== Maintenance Mode ====== --}}
    <div class="bg-white rounded-2xl border shadow-sm overflow-hidden transition-colors {{ $maintenance_mode ? 'border-red-300 ring-1 ring-red-100' : 'border-stone-200' }}">
        <div class="flex items-center justify-between gap-3 px-6 py-4 border-b {{ $maintenance_mode ? 'bg-red-50/60 border-red-100' : 'bg-stone-50 border-stone-100' }}">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-stone-800">Maintenance Mode</h3>
                    <p class="text-xs text-stone-400">Regular users are redirected to a maintenance page and can't log in. Administrators can still access everything.</p>
                </div>
            </div>
            <span class="shrink-0 text-xs font-semibold rounded-full px-3 py-1 {{ $maintenance_mode ? 'bg-red-100 text-red-700' : 'bg-stone-100 text-stone-500' }}">
                {{ $maintenance_mode ? 'Active' : 'Inactive' }}
            </span>
        </div>
        <div class="p-6 space-y-4">
            <label class="flex items-center gap-3 cursor-pointer w-fit">
                <input type="checkbox" wire:model="maintenance_mode" class="sr-only peer">
                <span class="w-10 h-6 bg-stone-200 peer-checked:bg-red-600 rounded-full relative transition-colors shrink-0">
                    <span class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-sm transition-transform peer-checked:translate-x-4"></span>
                </span>
                <span class="text-sm text-stone-600">Put the system in maintenance mode</span>
            </label>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1.5">Maintenance Page Message</label>
                <textarea wire:model="maintenance_message" rows="3" placeholder="Smart Market is undergoing scheduled maintenance. Please check back shortly."
                          class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent"></textarea>
                @error('maintenance_message')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <button wire:click="saveMaintenance" wire:loading.attr="disabled" wire:target="saveMaintenance"
                        wire:confirm="Save maintenance settings? If maintenance mode is checked, only admins will be able to use the site."
                        class="bg-orange-600 text-white rounded-xl px-6 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-60">
                    <span wire:loading.remove wire:target="saveMaintenance">Save Maintenance Settings</span>
                    <span wire:loading wire:target="saveMaintenance">Saving…</span>
                </button>
            </div>
        </div>
    </div>
</div>
