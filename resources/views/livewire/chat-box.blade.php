<div class="flex flex-col h-full"
     wire:poll.3000ms="loadMessages"
     x-on:message-sent.window="scrollToBottom()"
     x-init="scrollToBottom()">

    {{-- Chat header --}}
    <div class="flex items-center gap-3 px-4 py-3 border-b border-stone-200 bg-white shrink-0">
        <a href="{{ route('messages.index') }}" class="md:hidden p-1.5 rounded-lg hover:bg-stone-100 text-stone-500 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold shrink-0">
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
                    <div class="w-7 h-7 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold text-xs shrink-0 mb-1">
                        {{ strtoupper(substr($otherParty->name, 0, 1)) }}
                    </div>
                @endunless

                <div class="max-w-[85%] sm:max-w-sm lg:max-w-md">
                    {{-- Text --}}
                    @if($message->type === 'text')
                        <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed
                            {{ $isMine
                                ? 'bg-orange-600 text-white rounded-br-sm'
                                : 'bg-white border border-stone-200 text-stone-800 rounded-bl-sm shadow-sm' }}">
                            {{ $message->body }}
                        </div>

                    {{-- Image --}}
                    @elseif($message->type === 'image')
                        <div class="{{ $isMine ? 'rounded-2xl rounded-br-sm' : 'rounded-2xl rounded-bl-sm' }} overflow-hidden border border-stone-200 shadow-sm">
                            <a href="{{ asset('storage/' . $message->file_path) }}" target="_blank">
                                <img src="{{ asset('storage/' . $message->file_path) }}"
                                     alt="{{ $message->file_name }}"
                                     class="max-w-full max-h-60 object-cover hover:opacity-90 transition-opacity"
                                     loading="lazy" decoding="async">
                            </a>
                        </div>

                    {{-- Voice message --}}
                    @elseif($message->type === 'voice')
                        <div class="flex items-center gap-3 px-4 py-3 rounded-2xl
                            {{ $isMine
                                ? 'bg-orange-600 text-white rounded-br-sm'
                                : 'bg-white border border-stone-200 rounded-bl-sm shadow-sm' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isMine ? 'text-orange-100' : 'text-orange-500' }}"
                                 fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3zM19 10v2a7 7 0 01-14 0v-2H3v2a9 9 0 008 8.94V22H8v2h8v-2h-3v-1.06A9 9 0 0021 12v-2h-2z"/>
                            </svg>
                            <audio controls src="{{ asset('storage/' . $message->file_path) }}"
                                   class="h-8 max-w-[180px]" style="accent-color:{{ $isMine ? '#fff' : '#ea580c' }}">
                            </audio>
                        </div>

                    {{-- File --}}
                    @else
                        <a href="{{ asset('storage/' . $message->file_path) }}" target="_blank"
                           class="flex items-center gap-3 px-4 py-3 rounded-2xl hover:opacity-80 transition-opacity
                               {{ $isMine
                                   ? 'bg-orange-600 text-white rounded-br-sm'
                                   : 'bg-white border border-stone-200 text-stone-800 rounded-bl-sm shadow-sm' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                            </svg>
                            <span class="text-sm truncate max-w-[160px]">{{ $message->file_name }}</span>
                        </a>
                    @endif

                    {{-- Timestamp --}}
                    <p class="text-[10px] text-stone-400 mt-1 {{ $isMine ? 'text-right' : 'text-left' }} px-1">
                        {{ $message->created_at->format('h:i A') }}
                        @if($isMine && $message->read_at)
                            <span class="text-blue-400 ml-1">✓✓</span>
                        @endif
                    </p>
                </div>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center py-16 text-center">
                <div class="w-14 h-14 bg-orange-50 rounded-full flex items-center justify-center mb-3">
                    <svg class="w-7 h-7 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                </div>
                <p class="text-stone-500 font-medium text-sm">Start the conversation</p>
                <p class="text-stone-400 text-xs mt-1">Say hi to {{ $otherParty->name }}!</p>
            </div>
        @endforelse
    </div>

    {{-- Input area — Alpine scope is on this inner div, NOT the Livewire root --}}
    <div class="border-t border-stone-200 bg-white px-3 py-3 shrink-0"
         x-data="chatInput($wire)">

        {{-- Attachment preview --}}
        @if($attachment)
            <div class="flex items-center gap-2 bg-orange-50 border border-orange-200 rounded-xl px-3 py-2 mb-2 text-sm">
                <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <span class="text-orange-700 truncate flex-1">File attached — ready to send</span>
                <button wire:click="$set('attachment', null)" class="text-stone-400 hover:text-red-500 transition-colors ml-auto">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        @endif

        {{-- Voice recording indicator --}}
        <div x-show="recording"
             class="flex items-center gap-2 bg-red-50 border border-red-200 rounded-xl px-3 py-2 mb-2"
             style="display:none">
            <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></span>
            <span class="text-sm text-red-600 font-medium flex-1">Recording… tap mic again to send</span>
            <button @click="cancelRecording()"
                    class="text-stone-400 hover:text-red-500 transition-colors text-xs font-medium">Cancel</button>
        </div>

        <div class="flex items-center gap-2">

            {{-- Attach file --}}
            <label class="p-2.5 rounded-xl text-stone-400 hover:text-orange-600 hover:bg-orange-50 transition-colors cursor-pointer shrink-0 min-h-[44px] min-w-[44px] flex items-center justify-center" title="Attach file or image">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                </svg>
                <input type="file" wire:model="attachment" class="hidden"
                       accept="image/*,.pdf,.doc,.docx,.txt,.xlsx,.csv">
            </label>

            {{-- Voice record button (click to start / click again to send) --}}
            <button @click="toggleRecording()"
                    :class="recording
                        ? 'bg-red-500 text-white shadow-md scale-110 animate-pulse'
                        : 'text-stone-400 hover:text-orange-600 hover:bg-orange-50'"
                    class="p-2.5 rounded-xl transition-all shrink-0 min-h-[44px] min-w-[44px] flex items-center justify-center" title="Voice message">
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
                   :disabled="recording"
                   :placeholder="recording ? 'Recording voice…' : 'Type a message…'"
                   :class="recording ? 'opacity-50 cursor-not-allowed bg-stone-50' : ''"
                   class="flex-1 border border-stone-200 rounded-full px-4 py-2.5 text-sm text-stone-800 placeholder-stone-400
                          focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all min-h-[44px]">

            {{-- Send button — ALWAYS VISIBLE, no x-show --}}
            <button wire:click="sendMessage"
                    :disabled="(!$wire.body && !$wire.attachment) || recording"
                    class="p-2.5 bg-orange-600 text-white rounded-full hover:bg-orange-700 active:scale-95 transition-all
                           disabled:opacity-40 disabled:cursor-not-allowed shrink-0 min-h-[44px] min-w-[44px] flex items-center justify-center" title="Send">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                </svg>
            </button>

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
                alert('Microphone access is required for voice messages. Please allow it in your browser settings.');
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
