<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class ChatBox extends Component
{
    use WithFileUploads;

    public Conversation $conversation;

    public string $body = '';

    #[Rule(['attachment' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,txt,xlsx,csv'])]
    public $attachment = null;

    #[Rule(['voice' => 'nullable|file|max:10240|mimes:webm,ogg,mp4,wav,m4a'])]
    public $voice = null;

    public int $lastMessageId = 0;

    public function mount(Conversation $conversation): void
    {
        $this->conversation = $conversation;
        $this->authorizeAccess();
        $this->markRead();
        $this->lastMessageId = $this->conversation->messages()->latest('id')->value('id') ?? 0;
    }

    private function authorizeAccess(): void
    {
        $user = Auth::user();
        $isParty = $user->id === $this->conversation->buyer_id
            || ($user->seller && $user->seller->id === $this->conversation->seller_id);

        if (! $isParty) {
            abort(403);
        }
    }

    private function markRead(): void
    {
        Message::where('conversation_id', $this->conversation->id)
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function loadMessages(): void
    {
        $this->markRead();
    }

    public function sendMessage(): void
    {
        if (empty(trim($this->body)) && ! $this->attachment) {
            return;
        }

        $data = [
            'conversation_id' => $this->conversation->id,
            'sender_id'       => Auth::id(),
            'type'            => 'text',
        ];

        if ($this->attachment) {
            // Must repeat the #[Rule] attribute's mimes constraint here —
            // Livewire only applies attribute rules when validate() is
            // called with no arguments; an explicit rules array like this
            // one replaces them entirely rather than merging.
            $this->validate(['attachment' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,txt,xlsx,csv']);
            $path = $this->attachment->store('messages', config('filesystems.public_disk'));
            $mime = $this->attachment->getMimeType();
            $data['file_path'] = $path;
            $data['file_name'] = $this->attachment->getClientOriginalName();
            $data['file_size'] = $this->attachment->getSize();
            $data['type']      = str_starts_with($mime, 'image/') ? 'image' : 'file';
        }

        if (! empty(trim($this->body))) {
            $data['body'] = trim($this->body);
        }

        $msg = Message::create($data);
        $this->conversation->update(['last_message_at' => now()]);
        $this->lastMessageId = $msg->id;
        $this->body       = '';
        $this->attachment = null;

        $this->dispatch('message-sent');
    }

    public function sendVoice(): void
    {
        if (! $this->voice) {
            return;
        }

        // Same reasoning as sendMessage() above — must repeat the mimes
        // constraint from the #[Rule] attribute explicitly.
        $this->validate(['voice' => 'nullable|file|max:10240|mimes:webm,ogg,mp4,wav,m4a']);
        $path = $this->voice->store('messages/voice', config('filesystems.public_disk'));

        $msg = Message::create([
            'conversation_id' => $this->conversation->id,
            'sender_id'       => Auth::id(),
            'type'            => 'voice',
            'file_path'       => $path,
            'file_name'       => 'voice-' . now()->format('YmdHis') . '.webm',
            'file_size'       => $this->voice->getSize(),
        ]);

        $this->conversation->update(['last_message_at' => now()]);
        $this->lastMessageId = $msg->id;
        $this->voice = null;

        $this->dispatch('message-sent');
    }

    public function render()
    {
        $messages = Message::with('sender')
            ->where('conversation_id', $this->conversation->id)
            ->oldest()
            ->get();

        $this->markRead();

        $otherParty = Auth::id() === $this->conversation->buyer_id
            ? $this->conversation->seller->user
            : $this->conversation->buyer;

        return view('livewire.chat-box', compact('messages', 'otherParty'));
    }
}
