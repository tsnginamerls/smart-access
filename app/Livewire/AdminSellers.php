<?php

namespace App\Livewire;

use App\Mail\SellerAccountApproved;
use App\Mail\SellerAccountRejected;
use App\Models\Seller;
use App\Services\AuditService;
use App\Services\MailNotifier;
use App\Services\SmsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminSellers extends Component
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

    /** @var array<int, int> Seller IDs checked for bulk approval (pending tab only). */
    public array $selected = [];

    public function updatedFilter(): void { $this->resetPage(); $this->selected = []; }
    public function updatedSearch(): void { $this->resetPage(); $this->selected = []; }

    /** Refresh badges after the shared Moderate dialog acts on someone. */
    #[On('account-moderated')]
    public function refreshAfterModeration(): void {}

    public function viewSeller(int $id): void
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

    /** The admin's reason for approving a seller whose ID has an identity warning. */
    public string $approvalNote = '';

    public function verify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);
        $warning = $seller->user->identityWarning();
        $note = trim($this->approvalNote);
        $this->resetErrorBag('approvalNote');
        if ($warning && mb_strlen($note) < 10) {
            $this->addError('approvalNote', 'This ID has a warning — say why you approve it (at least 10 characters).');

            return;
        }

        $this->approveSeller($seller, $note ?: null, $warning);
        $this->approvalNote = '';

        $this->dispatch('toast', message: "✓ {$seller->user->name} has been approved.", type: 'success');
    }

    public function unverify(int $sellerId): void
    {
        $seller = Seller::with('user')->findOrFail($sellerId);
        $seller->update(['lgu_verified' => false, 'verified_by' => null, 'verified_at' => null]);

        AuditService::log(
            'seller.revoked',
            "Admin revoked approval for seller: {$seller->user->name} (#{$seller->id})",
            $seller,
            ['seller_id' => $seller->id]
        );

        if ($seller->user->phone) {
            app(SmsService::class)->sendLater(
                $seller->user->phone,
                __('notify.account_seller_revoked.sms', [], $seller->user->notificationLocale())
            );
        }

        $this->dispatch('toast', message: "{$seller->user->name}'s approval has been revoked.", type: 'error');
    }

    public function openRejectForm(int $sellerId): void
    {
        $this->rejectingId     = $sellerId;
        $this->showRejectForm  = true;
        $this->rejectionReason = '';
    }

    public function submitRejection(): void
    {
        $this->validate(['rejectionReason' => 'required|string|min:10|max:500']);

        $seller = Seller::with('user')->findOrFail($this->rejectingId);
        $seller->update([
            'lgu_verified'     => false,
            'rejection_reason' => $this->rejectionReason,
        ]);

        $seller->user->forceFill([
            'id_verification_status' => 'rejected',
            'id_rejection_reason'    => $this->rejectionReason,
            'id_review_note'         => $this->rejectionReason,
        ])->save();

        AuditService::log(
            'seller.rejected',
            "Admin rejected seller: {$seller->user->name} (#{$seller->id}). Reason: {$this->rejectionReason}",
            $seller,
            ['seller_id' => $seller->id, 'reason' => $this->rejectionReason]
        );

        if ($seller->user->phone) {
            app(SmsService::class)->sendLater(
                $seller->user->phone,
                __('notify.account_seller_rejected.sms', ['reason' => $this->rejectionReason], $seller->user->notificationLocale())
            );
        }

        MailNotifier::send($seller->user->email, new SellerAccountRejected($seller->user, $this->rejectionReason));

        $this->showRejectForm  = false;
        $this->rejectionReason = '';
        $this->rejectingId     = null;
        $this->dispatch('toast', message: "Rejection recorded.", type: 'warning');
    }

    /**
     * Shared by verify() and bulkApprove() so both go through the exact same
     * approve + ID-confirm + audit + SMS side effects.
     */
    private function approveSeller(Seller $seller, ?string $note = null, ?string $warning = null): void
    {
        $seller->update([
            'lgu_verified'     => true,
            'verified_by'      => Auth::id(),
            'verified_at'      => now(),
            'rejection_reason' => null,
        ]);

        // Approving the seller also confirms the government ID they
        // submitted at registration — one review action covers both.
        // forceFill(): these id_* review fields are deliberately excluded
        // from $fillable (a registrant must never be able to self-verify),
        // so admin-side writes have to bypass that guard explicitly.
        $seller->user->forceFill([
            'id_verification_status' => 'verified',
            'id_verified_at'         => now(),
            'id_verified_by'         => Auth::id(),
            'id_rejection_reason'    => null,
            'id_review_note'         => $note,
        ])->save();

        AuditService::log(
            'seller.approved',
            "Admin approved seller: {$seller->user->name} (#{$seller->id})" . ($warning ? " despite a warning ({$warning}) — reason: {$note}" : ($note ? " — note: {$note}" : '')),
            $seller,
            ['seller_id' => $seller->id, 'seller_name' => $seller->user->name, 'warning' => $warning, 'note' => $note, 'face_match_score' => $seller->user->face_match_score]
        );

        if ($seller->user->phone) {
            app(SmsService::class)->sendLater(
                $seller->user->phone,
                __('notify.account_seller_approved.sms', [], $seller->user->notificationLocale())
            );
        }

        MailNotifier::send($seller->user->email, new SellerAccountApproved($seller->user));
    }

    /**
     * Approves every checked, still-pending seller who has submitted all 4
     * verification documents — one with an incomplete application is
     * skipped rather than silently approved, and the admin is told how
     * many were skipped so nothing slips through by accident.
     */
    public function bulkApprove(): void
    {
        $sellers = Seller::with('user')
            ->whereIn('id', $this->selected)
            ->where('lgu_verified', false)
            ->get();

        $approved = 0;
        $skipped  = 0;

        $flagged = 0;
        foreach ($sellers as $seller) {
            if (! $seller->hasAllVerificationDocuments()) {
                $skipped++;
                continue;
            }
            // An identity warning needs an individual review with a stated reason.
            if ($seller->user->identityWarning()) {
                $flagged++;
                continue;
            }

            $this->approveSeller($seller);
            $approved++;
        }

        $this->selected = [];

        $message = "Approved {$approved} " . Str::plural('seller', $approved) . '.';
        if ($skipped > 0) {
            $message .= " Skipped {$skipped} with incomplete documents.";
        }
        if ($flagged > 0) {
            $message .= " Skipped {$flagged} with an identity warning — review each one.";
        }

        $this->dispatch('toast', message: $message, type: $approved > 0 ? 'success' : 'warning');
    }

    public function exportCsv()
    {
        $sellers = $this->baseQuery()->get();

        $filename = 'sellers-' . now()->format('Y-m-d-His') . '.csv';

        return Response::streamDownload(function () use ($sellers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Seller ID', 'Name', 'Phone', 'Email', 'Business Name', 'Status', 'Documents', 'Joined']);

            foreach ($sellers as $seller) {
                $status = $seller->lgu_verified ? 'Verified' : ($seller->rejection_reason ? 'Rejected' : 'Pending');
                fputcsv($out, [
                    $seller->id,
                    $seller->user->name ?? '',
                    $seller->user->phone ?? '',
                    $seller->user->email ?? '',
                    $seller->business_name ?? '',
                    $status,
                    $seller->verificationDocumentsSubmittedCount() . '/' . Seller::VERIFICATION_DOCUMENT_TOTAL,
                    $seller->created_at->format('Y-m-d'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** The same filtered/searched query used by both the table and the CSV export. */
    private function baseQuery()
    {
        return Seller::with(['user' => fn ($u) => $u->withCount(['duplicateFlags as open_duplicate_flags_count' => fn ($f) => $f->whereNull('resolved_at')]), 'verifier'])
            // Removed accounts live on Account Actions, not in this list.
            ->whereHas('user', fn ($u) => $u->whereNull('users.deleted_at'))
            ->when($this->filter === 'verified', fn ($q) => $q->where('lgu_verified', true))
            ->when($this->filter === 'pending',  fn ($q) => $q->where('lgu_verified', false)->whereNull('rejection_reason'))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->whereHas('user', fn ($u) => $u->where('name', 'like', $term)
                                ->orWhere('phone', 'like', $term))
                          ->orWhere('business_name', 'like', $term);
                });
            })
            // Pending applications are a review queue — the oldest one
            // waiting is the one most likely to get forgotten, so it goes
            // first. All/Verified stay newest-first (most recently relevant).
            ->when($this->filter === 'pending', fn ($q) => $q->oldest(), fn ($q) => $q->latest());
    }

    public function render()
    {
        $sellers = $this->baseQuery()->paginate(15);

        $viewingSeller = $this->viewingId
            ? Seller::with(['user', 'verifier'])->find($this->viewingId)
            : null;

        return view('livewire.admin-sellers', compact('sellers', 'viewingSeller'));
    }
}
