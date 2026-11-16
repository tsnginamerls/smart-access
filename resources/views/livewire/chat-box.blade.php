<div class="flex flex-col h-full"
     wire:poll.5s.visible="loadMessages"
     x-on:message-sent.window="scrollToBottom()"
     x-init="scrollToBottom()">

    {{-- Chat header --}}
    <div class="flex items-center gap-3 px-4 py-3 border-b border-stone-200 bg-white shrink-0">
        <a href="{{ route('messages.index') }}" class="md:hidden p-1.5 rounded-lg hover:bg-stone-100 text-stone-500 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="w-10 h-10 rounded-full bg-brand-100 flex items-center justify-center text-brand-600 font-bold shrink-0">
            {{ strtoupper(substr($otherParty->name, 0, 1)) }}
        </div>
        <div class="min-w-0">
            <p class="font-semibold text-stone-800 truncate">{{ $otherParty->name }}</p>
            <p class="text-xs text-stone-400 capitalize">{{ $otherParty->role }}</p>
        </div>
    </div>

    {{-- Messages area --}}
    <div id="chat-messages"
         class="flex-1 overflow-y-auto px-4 py-4 space-y-2 scroll-smooth"
         x-ref="messages">

        @forelse($messages as $message)
            @php $isMine = $message->sender_id === auth()->id(); @endphp
            <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }} items-end gap-2">

                {{-- Other party avatar --}}
                @unless($isMine)
                    <div class="w-7 h-7 rounded-full bg-brand-100 flex items-center justify-center text-brand-600 font-bold text-xs shrink-0 mb-1">
                        {{ strtoupper(substr($otherParty->name, 0, 1)) }}
                    </div>
                @endunless

                <div class="max-w-[85%] sm:max-w-sm lg:max-w-md">
                    {{-- Text --}}
                    @if($message->type === 'text')
                        <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed
                            {{ $isMine
                                ? 'bg-brand-600 text-white rounded-br-sm'
                                : 'bg-white border border-stone-200 text-stone-800 rounded-bl-sm shadow-sm' }}">
                            {{ $message->body }}
                        </div>

                    {{-- Image --}}
                    @elseif($message->type === 'image')
                        <div class="{{ $isMine ? 'rounded-2xl rounded-br-sm' : 'rounded-2xl rounded-bl-sm' }} overflow-hidden border border-stone-200 shadow-sm">
                            <a href="{{ storage_url($message->file_path) }}" target="_blank">
                                <img src="{{ storage_url($message->file_path) }}"
                                     alt="{{ $message->file_name }}"
                                     class="h-48 sm:h-60 w-auto max-w-full object-cover hover:opacity-90 transition-opacity"
                                     loading="lazy" decoding="async">
                            </a>
                        </div>

                    {{-- Voice message --}}
                    @elseif($message->type === 'voice')
                        <div class="flex items-center gap-3 px-4 py-3 rounded-2xl
                            {{ $isMine
                                ? 'bg-brand-600 text-white rounded-br-sm'
                                : 'bg-white border border-stone-200 rounded-bl-sm shadow-sm' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isMine ? 'text-brand-100' : 'text-brand-500' }}"
                                 fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3zM19 10v2a7 7 0 01-14 0v-2H3v2a9 9 0 008 8.94V22H8v2h8v-2h-3v-1.06A9 9 0 0021 12v-2h-2z"/>
                            </svg>
                            <audio controls src="{{ storage_url($message->file_path) }}"
                                   class="h-8 max-w-[180px]" style="accent-color:{{ $isMine ? '#fff' : '#ea580c' }}">
                            </audio>
                        </div>

                    {{-- File --}}
                    @else
                        <a href="{{ storage_url($message->file_path) }}" target="_blank"
                           class="flex items-center gap-3 px-4 py-3 rounded-2xl hover:opacity-80 transition-opacity
                               {{ $isMine
                                   ? 'bg-brand-600 text-white rounded-br-sm'
                                   : 'bg-white border border-stone-200 text-stone-800 rounded-bl-sm shadow-sm' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                            </svg>
                            <span class="text-sm truncate max-w-[160px]">{{ $message->file_name }}</span>
                        </a>
                    @endif

                    {{-- Timestamp --}}
                    <p class="text-[11px] text-stone-400 mt-1 {{ $isMine ? 'text-right' : 'text-left' }} px-1">
                        {{ $message->created_at->format('h:i A') }}
                        @if($isMine && $message->read_at)
                            <span class="text-info-400 ml-1">✓✓</span>
                        @endif
                    </p>
                </div>
            </div>
        @empty
            <x-ui.empty-state icon="👋" class="border-0 bg-transparent my-auto" :title="__('chat.start_title')" :body="__('chat.start_body', ['name' => $otherParty->name])" />
        @endforelse
    </div>

    {{-- Input area — Alpine scope is on this inner div, NOT the Livewire root --}}
    <div class="border-t border-stone-200 bg-white px-3 py-3 shrink-0"
         x-data="chatInput($wire)">

        {{-- Attachment preview --}}
        @if($attachment)
            <div class="flex items-center gap-2 bg-brand-50 border border-brand-200 rounded-xl px-3 py-2 mb-2 text-sm">
                <svg class="w-4 h-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <span class="text-brand-700 truncate flex-1">{{ __('chat.file_attached') }}</span>
                <button type="button" wire:click="$set('attachment', null)" aria-label="{{ __('chat.remove_attachment') }}" class="-m-2 w-11 h-11 flex items-center justify-center rounded-xl text-stone-400 hover:text-danger-500 transition-colors ml-auto">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        @endif

        {{-- Voice recording indicator --}}
        <div x-show="recording"
             class="flex items-center gap-2 bg-danger-50 border border-danger-200 rounded-xl px-3 py-2 mb-2"
             style="display:none">
            <span class="w-2 h-2 bg-danger-500 rounded-full animate-pulse"></span>
            <span class="text-sm text-danger-600 font-medium flex-1">{{ __('chat.recording') }}</span>
            <button type="button" @click="cancelRecording()"
                    class="min-h-[44px] px-2 text-stone-500 hover:text-danger-600 transition-colors text-xs font-medium">{{ __('chat.cancel') }}</button>
        </div>

        <div x-data="connectionStatus()">
        <p x-cloak x-show="!online" role="alert" data-offline-chat
           class="mb-2 rounded-xl bg-warning-50 border border-warning-200 px-3 py-2 text-sm text-warning-800">{{ __('chat.offline_notice') }}</p>
        <div class="flex items-center gap-2">

            {{-- Attach file --}}
            <label :class="!online && 'opacity-40 pointer-events-none'" class="p-2.5 rounded-xl text-stone-400 hover:text-brand-600 hover:bg-brand-50 transition-colors cursor-pointer shrink-0 min-h-[44px] min-w-[44px] flex items-center justify-center" title="{{ __('chat.attach') }}" aria-label="{{ __('chat.attach') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <input type="file" wire:model="attachment" class="hidden" :disabled="!online"
                       accept="image/*,.pdf,.doc,.docx,.txt,.xlsx,.csv">
            </label>

            {{-- Voice record button (click to start / click again to send) --}}
            <button @click="toggleRecording()"
                    :disabled="!online"
                    :class="recording
                        ? 'bg-danger-500 text-white shadow-md scale-110 animate-pulse'
                        : 'text-stone-400 hover:text-brand-600 hover:bg-brand-50'"
                    class="p-2.5 rounded-xl transition-all shrink-0 min-h-[44px] min-w-[44px] flex items-center justify-center" title="{{ __('chat.voice') }}" aria-label="{{ __('chat.voice') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/>
                </svg>
            </button>

            {{-- Hidden voice file input --}}
            <input type="file" wire:model="voice" id="voice-file-input" class="hidden" accept="audio/*">

            {{-- Text input — ALWAYS VISIBLE, no x-show --}}
            <input wire:model.live="body"
                   wire:keydown.enter="sendMessage"
                   type="text"
                   :disabled="recording || !online"
                   :placeholder="recording ? @js(__('chat.recording_placeholder')) : @js(__('chat.type_message'))"
                   :class="recording ? 'opacity-50 cursor-not-allowed bg-stone-50' : ''"
                   class="flex-1 border border-stone-200 rounded-full px-4 py-2.5 text-sm text-stone-800 placeholder-stone-400
                          focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent transition-all min-h-[44px]">

            {{-- Send button — ALWAYS VISIBLE, no x-show --}}
            <button wire:click="sendMessage"
                    :disabled="(!$wire.body && !$wire.attachment) || recording || !online"
                    class="p-2.5 bg-brand-600 text-white rounded-full hover:bg-brand-700 active:scale-95 transition-all
                           disabled:opacity-40 disabled:cursor-not-allowed shrink-0 min-h-[44px] min-w-[44px] flex items-center justify-center" title="{{ __('chat.send') }}" aria-label="{{ __('chat.send') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
            </button>

        </div>
        </div>
    </div>
</div>

<script>
function scrollToBottom() {
    const el = document.getElementById('chat-messages');
    if (el) el.scrollTop = el.scrollHeight;
}

function chatInput($wire) {
    return {
        recording: false,
        mediaRecorder: null,
        chunks: [],
        stream: null,

        async toggleRecording() {
            if (this.recording) {
                this.stopRecording();
            } else {
                await this.startRecording();
            }
        },

        async startRecording() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.chunks = [];
                this.mediaRecorder = new MediaRecorder(this.stream, { mimeType: 'audio/webm' });

                this.mediaRecorder.ondataavailable = (e) => {
                    if (e.data.size > 0) this.chunks.push(e.data);
                };

                this.mediaRecorder.onstop = async () => {
                    if (this.stream) {
                        this.stream.getTracks().forEach(t => t.stop());
                        this.stream = null;
                    }
                    if (this.chunks.length === 0) return;
                    const blob = new Blob(this.chunks, { type: 'audio/webm' });
                    const file = new File([blob], 'voice-' + Date.now() + '.webm', { type: 'audio/webm' });

                    const dt = new DataTransfer();
                    dt.items.add(file);
                    const input = document.getElementById('voice-file-input');
                    if (input) {
                        input.files = dt.files;
                        input.dispatchEvent(new Event('change'));
                        setTimeout(() => $wire.sendVoice(), 1500);
                    }
                };

                this.mediaRecorder.start();
                this.recording = true;
            } catch (err) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { message: @js(__('chat.mic_blocked')), type: 'error' } }));
            }
        },

        stopRecording() {
            if (this.mediaRecorder && this.recording) {
                this.mediaRecorder.stop();
                this.recording = false;
            }
        },

        cancelRecording() {
            this.chunks = [];
            if (this.mediaRecorder && this.recording) {
                this.mediaRecorder.onstop = null;
                this.mediaRecorder.stop();
            }
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
            this.recording = false;
            this.mediaRecorder = null;
        }
    }
}
</script>
