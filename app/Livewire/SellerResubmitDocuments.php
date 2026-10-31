<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Models\User;
use App\Services\LivenessEvidence;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Lets a rejected seller fix and resubmit their documents on their EXISTING
 * account, without touching registration/uniqueness at all — the original
 * gap here wasn't just that the UI didn't show a resubmit form, it's that
 * re-registering from scratch was a dead end too (phone/email stay taken by
 * the rejected account, and there was no admin path to free them up). Every
 * document is optional to re-upload individually: a rejection might only be
 * about one document, so a seller shouldn't be forced to re-supply files
 * that were never the problem — anything left blank keeps its existing path.
 */
class SellerResubmitDocuments extends Component
{
    use WithFileUploads;

    public string $id_type = '';
    public string $id_number = '';
    public $id_document = null;
    public $id_document_back = null;
    // The selfie comes only from the live face scan (<x-face-scan :wire>),
    // which uploads it with one photo per step and the scan summary.
    public $selfie = null;
    public $liveness_frames = null;
    public ?string $liveness_result = null;
    public ?bool $face_scan_consent = null;
    public $dti_cert = null;
    public $sanitary_permit = null;
    public $barangay_clearance = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->id_type = $user->id_type ?? '';
        $this->id_number = $user->id_number ?? '';
    }

    public function resubmit(): void
    {
        $user = Auth::user();
        $seller = $user->seller;

        $this->validate([
            'id_type' => 'required|in:' . implode(',', array_keys(User::ID_TYPES)),
            'id_number' => 'required|string|max:50',
            // Required only if there's no existing document on file at all
            // (shouldn't normally happen — registration requires one — but
            // don't leave a seller with literally no ID on record).
            'id_document' => ($user->id_document_path ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'id_document_back' => ($user->id_document_back_path ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'selfie' => ($user->selfie_path ? 'nullable' : 'required') . '|image|mimes:jpeg,png,jpg|max:5120',
            // Same rule for the (now required) accreditation documents.
            'dti_cert' => ($seller?->dti_cert_path ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'sanitary_permit' => ($seller?->sanitary_permit_path ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'barangay_clearance' => ($seller?->barangay_clearance_path ? 'nullable' : 'required') . '|file|mimes:jpeg,png,jpg,pdf|max:5120',
            ...LivenessEvidence::rules('required_with:selfie'),
        ], LivenessEvidence::messages());

        $userUpdates = [
            'id_type' => $this->id_type,
            'id_number' => $this->id_number,
        ];

        if ($this->id_document) {
            $userUpdates['id_document_path'] = $this->id_document->store('id-documents', config('filesystems.private_disk'));
        }
        if ($this->id_document_back) {
            $userUpdates['id_document_back_path'] = $this->id_document_back->store('id-documents', config('filesystems.private_disk'));
        }
        if ($this->selfie) {
            $userUpdates['selfie_path'] = $this->selfie->store('selfies', config('filesystems.private_disk'));
        }

        $user->update($userUpdates);
        $identity = [
            'id_verification_status' => 'pending',
            'id_rejection_reason' => null,
            'id_number_normalized' => \App\Services\DuplicateAccountDetector::normalizeIdNumber($this->id_number),
        ];
        // New ID front or selfie → the old face check no longer applies; the
        // admin re-runs it on the new photos during review.
        if ($this->id_document || $this->selfie) {
            $identity += ['face_match_status' => null, 'face_match_score' => null, 'face_match_source' => null, 'face_checked_at' => null];
            if ($this->selfie) {
                $identity['face_descriptor'] = null;
                // Taken by the live face scan (the only way to give one here too).
                $identity['liveness_status'] = 'passed';
                $identity['liveness_checked_at'] = now();
                $identity['selfie_hash'] = hash('sha256', (string) $this->selfie->get());
            }
            if ($this->id_document) {
                $identity['id_ocr_status'] = null; // re-checked by the admin on the new photo
                $identity['id_name_status'] = null;
                $identity['id_ocr_source'] = null;
                $identity['id_ocr_checked_at'] = null;
                $identity['id_document_hash'] = hash('sha256', (string) $this->id_document->get());
            }
        }
        $user->forceFill($identity)->save();
        if ($this->selfie) {
            LivenessEvidence::store($user, (array) $this->liveness_frames, $this->liveness_result);
        }

        $sellerUpdates = ['rejection_reason' => null];

        if ($this->dti_cert) {
            $sellerUpdates['dti_cert_path'] = $this->dti_cert->store('sellers/docs', config('filesystems.public_disk'));
        }
        if ($this->sanitary_permit) {
            $sellerUpdates['sanitary_permit_path'] = $this->sanitary_permit->store('sellers/docs', config('filesystems.public_disk'));
        }
        if ($this->barangay_clearance) {
            $sellerUpdates['barangay_clearance_path'] = $this->barangay_clearance->store('sellers/docs', config('filesystems.public_disk'));
        }

        $seller->update($sellerUpdates);

        AuditService::log(
            'seller.resubmitted',
            "Seller resubmitted documents after rejection: {$user->name} (#{$seller->id})",
            $seller
        );

        // Full redirect rather than a Livewire refresh — seller.pending is a
        // plain Blade route that re-fetches $seller fresh, and the page
        // branches its whole layout on rejection_reason being present.
        $this->redirect(route('seller.pending'));
    }

    public function render()
    {
        return view('livewire.seller-resubmit-documents', ['idTypes' => User::ID_TYPES]);
    }
}
