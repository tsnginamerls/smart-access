<?php

namespace App\Livewire;

use App\Models\AccountDuplicateFlag;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DuplicateAccountDetector;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The "Identity check" panel in the admin buyer/seller review dialogs:
 *   - Face recognition: the browser (resources/js/face-match.js) compares the
 *     stored ID front with the stored selfie and reports back here. This
 *     admin-run result replaces the one from the registration page, which
 *     the registrant's own browser produced and so can't be trusted.
 *   - Possible duplicate accounts (DuplicateAccountDetector), re-scanned
 *     with the new face signature.
 * The admin still decides — this is evidence for the review, not a verdict.
 */
class AdminIdentityCheck extends Component
{
    #[Locked]
    public int $userId;

    public function mount(int $userId): void
    {
        $this->userId = $userId;
    }

    /** Result of the in-browser face comparison on the stored files. */
    public function saveFaceResult(string $status, ?float $score = null, mixed $descriptor = null): void
    {
        if (! in_array($status, ['match', 'mismatch', 'no_face', 'unchecked'], true)) {
            return;
        }

        $user = User::findOrFail($this->userId);
        $parsed = DuplicateAccountDetector::parseDescriptor($descriptor);

        $user->forceFill([
            'face_match_status' => $status,
            'face_match_score' => in_array($status, ['match', 'mismatch'], true) && $score !== null ? max(0, min(100, $score)) : null,
            'face_match_source' => 'admin',
            'face_checked_at' => now(),
            'face_descriptor' => $parsed ? json_encode($parsed) : $user->face_descriptor,
        ])->save();

        AuditService::log('identity.face_checked', "Face check for {$user->name} (#{$user->id}): {$status}" . ($score !== null ? " ({$score}%)" : ''), $user);

        $new = DuplicateAccountDetector::scan($user);
        if ($new > 0) {
            $this->dispatch('toast', message: "{$new} possible duplicate account(s) found — see below.", type: 'warning');
        }
    }

    /**
     * Result of reading the stored ID front (OCR, id-check.js) and comparing
     * the account's ID number and name with it — replaces the result from the
     * registration page, like the face check.
     */
    public function saveIdResult(string $number, string $name): void
    {
        $valid = ['match', 'mismatch', 'unreadable', 'unchecked'];
        if (! in_array($number, $valid, true) || ! in_array($name, $valid, true)) {
            return;
        }

        $user = User::findOrFail($this->userId);
        $user->forceFill([
            'id_ocr_status' => $number,
            'id_name_status' => $name,
            'id_ocr_source' => 'admin',
            'id_ocr_checked_at' => now(),
        ])->save();

        AuditService::log('identity.id_details_checked', "ID details check for {$user->name} (#{$user->id}): number {$number}, name {$name}", $user);
    }

    public function rescan(): void
    {
        $new = DuplicateAccountDetector::scan(User::findOrFail($this->userId));
        $this->dispatch('toast', message: $new ? "{$new} new possible duplicate(s) found." : 'No new duplicates found.', type: $new ? 'warning' : 'success');
    }

    public function resolveFlag(int $flagId): void
    {
        $flag = AccountDuplicateFlag::where('user_id', $this->userId)->findOrFail($flagId);
        $flag->update(['resolved_at' => now(), 'resolved_by' => Auth::id()]);

        AuditService::log('account.duplicate_dismissed', "Admin marked as not a duplicate: #{$flag->user_id} vs #{$flag->matched_user_id} — {$flag->label()}", $flag->user);
        $this->dispatch('toast', message: 'Marked as not a duplicate.', type: 'success');
    }

    public function render()
    {
        $user = User::findOrFail($this->userId);
        $images = fn (?string $path) => $path && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);

        return view('livewire.admin-identity-check', [
            'user' => $user,
            'canCompare' => $images($user->id_document_path) && $images($user->selfie_path),
            'idUrl' => $user->id_document_path ? route('admin.users.id-document', $user) : null,
            'selfieUrl' => $user->selfie_path ? route('admin.users.selfie', $user) : null,
            'flags' => AccountDuplicateFlag::open()->where('user_id', $user->id)->with('matchedUser.seller')->get(),
            // Also show flags raised the other way round (this account matched by a newer one).
            'matchedBy' => AccountDuplicateFlag::open()->where('matched_user_id', $user->id)->with('user.seller')->get(),
        ]);
    }
}
