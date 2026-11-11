<?php

namespace Tests\Feature;

use App\Livewire\ChatBox;
use App\Models\Conversation;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression test: ChatBox's #[Rule] attributes declare a mimes allowlist for
 * attachments/voice notes, but the actual validate() calls in sendMessage()/
 * sendVoice() passed an explicit rules array with no mimes constraint —
 * Livewire only applies attribute rules when validate() is called with no
 * arguments, so an explicit array silently drops them. Any file type was
 * being accepted up to the 10MB size cap.
 */
class ChatBoxAttachmentValidationTest extends TestCase
{
    use RefreshDatabase;

    private function makeConversation(): array
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $sellerUser = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'business_name' => 'Test Seller Co']);

        $conversation = Conversation::create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        return [$buyer, $conversation];
    }

    public function test_sending_is_switched_off_while_offline(): void
    {
        [$buyer, $conversation] = $this->makeConversation();

        Livewire::actingAs($buyer)
            ->test(ChatBox::class, ['conversation' => $conversation])
            ->assertSeeHtml('data-offline-chat')
            ->assertSee(__('chat.offline_notice'))
            ->assertSeeHtml(':disabled="recording || !online"')
            ->assertSeeHtml('|| recording || !online"');
    }

    public function test_a_disallowed_file_type_is_rejected(): void
    {
        Storage::fake(config('filesystems.public_disk'));
        [$buyer, $conversation] = $this->makeConversation();

        Livewire::actingAs($buyer)
            ->test(ChatBox::class, ['conversation' => $conversation])
            ->set('attachment', UploadedFile::fake()->create('malicious.html', 10, 'text/html'))
            ->call('sendMessage')
            ->assertHasErrors(['attachment' => 'mimes']);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_an_allowed_file_type_is_accepted(): void
    {
        Storage::fake(config('filesystems.public_disk'));
        [$buyer, $conversation] = $this->makeConversation();

        Livewire::actingAs($buyer)
            ->test(ChatBox::class, ['conversation' => $conversation])
            ->set('attachment', UploadedFile::fake()->image('photo.jpg'))
            ->call('sendMessage')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_a_disallowed_voice_file_type_is_rejected(): void
    {
        Storage::fake(config('filesystems.public_disk'));
        [$buyer, $conversation] = $this->makeConversation();

        Livewire::actingAs($buyer)
            ->test(ChatBox::class, ['conversation' => $conversation])
            ->set('voice', UploadedFile::fake()->create('payload.exe', 10, 'application/x-msdownload'))
            ->call('sendVoice')
            ->assertHasErrors(['voice' => 'mimes']);

        $this->assertDatabaseCount('messages', 0);
    }
}
