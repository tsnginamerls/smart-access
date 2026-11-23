<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\AuditService;
use App\Services\DuplicateAccountDetector;
use App\Services\LivenessEvidence;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "ID verification" on the buyer's Settings and the seller's profile: what is
 * on file (ID front, ID back, live face scan), the review status, and a form
 * to add or replace them — for accounts that registered before the ID was
 * required, were rejected, or want to fix a photo while it's still pending.
 *
 * Same rules as registration: a photo of the ID front (JPG/PNG — the admin's
 * ID check reads it), the back (photo or PDF), a selfie only from the live
 * face scan, and the duplicate checks (DuplicateAccountDetector, ignoring this
 * account). Submitting puts the account back in the admin's review queue
 * (id_verification_status = pending) with the old face/ID check results
 * cleared for the new photos. A verified ID can't be changed here.
 */
class IdVerificationCard extends Component
{
    use WithFileUploads;

    public bool $editing = false;

    public string $id_type = '';
    public string $id_number = '';
    public $id_document = null;
    public $id_document_back = null;
    // From the live face scan (<x-face-scan :wire>): selfie, one photo per step, summary, consent.
    public $selfie = null;
    public $liveness_frames = null;
    public ?string $liveness_result = null;
    public ?bool $face_scan_consent = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->canShop() || $user->isSeller()), 403);

        $this->id_type = (string) $user->id_type;
        $this->id_number = (string) $user->id_number;
        $this->editing = self::needsSubmission($user);
    }

    /** Nothing (or not everything) on file yet, or the admin rejected it. */
    public static function needsSubmission(User $user): bool
    {
        return $user->id_verification_status === 'rejected'
            || blank($user->id_verification_status)
            || ! $user->id_document_path || ! $user->id_document_back_path || ! $user->selfie_path;
    }

    public function startEditing(): void
    {
        abort_if(Auth::user()->id_verification_status === 'verified', 403);
        $this->editing = true;
    }

    public function cancel(): void
    {
        $this->reset(['id_document', 'id_document_back', 'selfie', 'liveness_frames', 'liveness_result', 'face_scan_consent']);
        $this->resetErrorBag();
        $this->editing = self::needsSubmission(Auth::user());
    }

    public function submit(): void
    {
        $user = Auth::user();
        abort_if($user->id_verification_status === 'verified', 403);

        $this->id_number = trim($this->id_number);
        $this->validate([
            'id_type' => ['required', Rule::in(array_keys(User::ID_TYPES))],
            'id_number' => 'required|string|max:50',
            // A photo of the front (the ID check reads it); the back may be a PDF.
            'id_document' => [$user->id_document_path ? 'nullable' : 'required', 'file', 'mimes:jpeg,png,jpg', 'max:5120'],
            'id_document_back' => [$user->id_document_back_path ? 'nullable' : 'required', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
            'selfie' => [$user->selfie_path ? 'nullable' : 'required', 'image', 'mimes:jpeg,png,jpg', 'max:5120'],
            ...LivenessEvidence::rules('required_with:selfie'),
        ], [
            'id_document.mimes' => __('identity.id_front_image'),
            'selfie.required' => __('idverify.scan_required'),
            ...LivenessEvidence::messages(),
        ], [
            'id_type' => __('idverify.id_type'), 'id_number' => __('idverify.id_number'),
            'id_document' => __('idverify.front'), 'id_document_back' => __('idverify.back'), 'selfie' => __('idverify.selfie'),
        ]);

        $changed = $this->id_document || $this->id_document_back || $this->selfie
            || $this->id_type !== (string) $user->id_type || $this->id_number !== (string) $user->id_number;
        if (! $changed && $user->id_verification_status === 'rejected') {
            $this->addError('id_document', __('idverify.nothing_new'));

            return;
        }

        $role = $user->isSeller() ? 'seller' : 'buyer';
        $duplicates = DuplicateAccountDetector::registrationErrors(['id_number' => $this->id_number], $role, $this->id_document, $this->selfie, $user->id);
        if ($duplicates) {
            foreach ($duplicates as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        $disk = config('filesystems.private_disk');
        $updates = [
            'id_type' => $this->id_type,
            'id_number' => $this->id_number,
            'id_number_normalized' => DuplicateAccountDetector::normalizeIdNumber($this->id_number),
            'id_verification_status' => 'pending',
            'id_rejection_reason' => null,
        ];
        if ($this->id_document) {
            $updates += [
                'id_document_path' => $this->id_document->store('id-documents', $disk),
                'id_document_hash' => hash('sha256', (string) $this->id_document->get()),
                // The admin re-runs the ID check and face check on the new photo.
                'id_ocr_status' => null, 'id_name_status' => null, 'id_ocr_source' => null, 'id_ocr_checked_at' => null,
            ];
        }
        if ($this->id_document_back) {
            $updates['id_document_back_path'] = $this->id_document_back->store('id-documents', $disk);
        }
        if ($this->selfie) {
            $updates += [
                'selfie_path' => $this->selfie->store('selfies', $disk),
                'selfie_hash' => hash('sha256', (string) $this->selfie->get()),
                'face_descriptor' => null,
                'liveness_status' => 'passed',
                'liveness_checked_at' => now(),
            ];
        }
        if ($this->id_document || $this->selfie) {
            $updates += ['face_match_status' => null, 'face_match_score' => null, 'face_match_source' => null, 'face_checked_at' => null];
        }

        $user->forceFill($updates)->save();
        if ($this->selfie) {
            LivenessEvidence::store($user, (array) $this->liveness_frames, $this->liveness_result);
        }
        DuplicateAccountDetector::scan($user->fresh());

        $newFiles = array_keys(array_filter([
            'id_document' => (bool) $this->id_document,
            'id_document_back' => (bool) $this->id_document_back,
            'selfie' => (bool) $this->selfie,
        ]));
        AuditService::log('user.id_submitted', "{$user->name} submitted their government ID for verification from their profile.", $user, ['files' => $newFiles]);

        $this->reset(['id_document', 'id_document_back', 'selfie', 'liveness_frames', 'liveness_result', 'face_scan_consent']);
        $this->editing = false;
        $this->dispatch('toast', message: __('idverify.submitted'), type: 'success');
    }

    public function render()
    {
        return view('livewire.id-verification-card', ['user' => Auth::user()->fresh(), 'idTypes' => User::ID_TYPES]);
    }
}
