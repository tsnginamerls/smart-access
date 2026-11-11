<?php

namespace App\Livewire;

use App\Mail\BuyerIdRejected;
use App\Mail\BuyerIdVerified;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MailNotifier;
use App\Services\SmsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminBuyers extends Component
{
    use WithPagination;

    public string $filter    = 'all';
    // URL-bound so Account Actions can link straight to someone's review.
    #[Url(except: '')]
    public string $search    = '';
    public ?int   $viewingId = null;

    public string $rejectionReason = '';
    public bool   $showRejectForm  = false;
    public ?int   $rejectingId     = null;

    public function updatedFilter(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    /** Refresh badges after the shared Moderate dialog acts on someone. */
    #[On('account-moderated')]
    public function refreshAfterModeration(): void {}

    public function viewBuyer(int $id): void
    {
        $this->viewingId       = $id;
        $this->showRejectForm  = false;
        $this->rejectionReason = '';
    }

    public function closeView(): void
    {
        $this->viewingId       = null;
        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
    }

    /** The admin's reason for approving an ID that has an identity warning. */
    public string $approvalNote = '';

    public function verify(int $userId): void
    {
        $buyer = User::where('role', 'buyer')->findOrFail($userId);
        $warning = $buyer->identityWarning();
        $note = trim($this->approvalNote);
        $this->resetErrorBag('approvalNote');
        if ($warning && mb_strlen($note) < 10) {
            $this->addError('approvalNote', 'This ID has a warning — say why you approve it (at least 10 characters).');

            return;
        }
        // forceFill(): these id_* review fields are deliberately excluded
        // from $fillable (a registrant must never be able to self-verify).
        $buyer->forceFill([
            'id_verification_status' => 'verified',
            'id_verified_at'         => now(),
            'id_verified_by'         => Auth::id(),
            'id_rejection_reason'    => null,
            'id_review_note'         => $note ?: null,
        ])->save();

        AuditService::log(
            'buyer.id_verified',
            "Admin verified buyer ID: {$buyer->name} (#{$buyer->id})" . ($warning ? " despite a warning ({$warning}) — reason: {$note}" : ($note ? " — note: {$note}" : '')),
            $buyer,
            ['user_id' => $buyer->id, 'warning' => $warning, 'note' => $note ?: null, 'face_match_score' => $buyer->face_match_score]
        );
        $this->approvalNote = '';

        $this->notifyBuyer($buyer, new BuyerIdVerified($buyer), __('notify.account_buyer_verified.sms', [], $buyer->notificationLocale()));

        $this->dispatch('toast', message: "✓ {$buyer->name}'s ID has been verified.", type: 'success');
    }

    public function unverify(int $userId): void
    {
        $buyer = User::where('role', 'buyer')->findOrFail($userId);
        $buyer->forceFill([
            'id_verification_status' => 'pending',
            'id_verified_at'         => null,
            'id_verified_by'         => null,
        ])->save();

        AuditService::log(
            'buyer.id_verification_revoked',
            "Admin revoked ID verification for buyer: {$buyer->name} (#{$buyer->id})",
            $buyer,
            ['user_id' => $buyer->id]
        );

        $this->dispatch('toast', message: "{$buyer->name}'s ID verification has been revoked.", type: 'error');
    }

    public function openRejectForm(int $userId): void
    {
        $this->rejectingId     = $userId;
        $this->showRejectForm  = true;
        $this->rejectionReason = '';
    }

    public function submitRejection(): void
    {
        $this->validate(['rejectionReason' => 'required|string|min:10|max:500']);

        $buyer = User::where('role', 'buyer')->findOrFail($this->rejectingId);
        $buyer->forceFill([
            'id_verification_status' => 'rejected',
            'id_rejection_reason'    => $this->rejectionReason,
            'id_review_note'         => $this->rejectionReason,
        ])->save();

        AuditService::log(
            'buyer.id_rejected',
            "Admin rejected buyer ID: {$buyer->name} (#{$buyer->id}). Reason: {$this->rejectionReason}",
            $buyer,
            ['user_id' => $buyer->id, 'reason' => $this->rejectionReason]
        );

        $this->notifyBuyer($buyer, new BuyerIdRejected($buyer, $this->rejectionReason),
            __('notify.account_buyer_rejected.sms', ['reason' => $this->rejectionReason], $buyer->notificationLocale()));

        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
        $this->dispatch('toast', message: 'Rejection recorded.', type: 'warning');
    }

    public function render()
    {
        $buyers = User::where('role', 'buyer')
            ->with('idVerifier')
            ->withCount(['duplicateFlags as open_duplicate_flags_count' => fn ($f) => $f->whereNull('resolved_at')])
            ->when($this->filter !== 'all', fn ($q) => $q->where('id_verification_status', $this->filter))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                          ->orWhere('phone', 'like', $term)
                          ->orWhere('email', 'like', $term)
                          ->orWhere('id_number', 'like', $term);
                });
            })
            ->latest()
            ->paginate(15);

        $viewingBuyer = $this->viewingId
            ? User::where('role', 'buyer')->with('idVerifier')->find($this->viewingId)
            : null;

        return view('livewire.admin-buyers', compact('buyers', 'viewingBuyer'));
    }

    /**
     * The buyer hears about the ID decision by email (their Gmail, when they
     * gave one at sign-up) or, with no email on file, by SMS — in their own
     * language either way.
     */
    private function notifyBuyer(User $buyer, \Illuminate\Mail\Mailable $mail, string $sms): void
    {
        if ($buyer->email) {
            MailNotifier::send($buyer->email, $mail);
        } elseif ($buyer->phone) {
            app(SmsService::class)->sendLater($buyer->phone, $sms);
        }
    }
}
