<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDocumentController extends Controller
{
    /**
     * Streams a user's government-ID upload. Admin-only (the whole /admin
     * route group requires role:admin) — this is the ONLY way to reach the
     * file, since it's stored on the private upload disk (config('filesystems.
     * private_disk') — 'local' locally, 'r2_private' in production), not the
     * public one, and is never referenced by a public URL anywhere in the app.
     */
    public function idDocument(User $user): StreamedResponse
    {
        abort_unless($user->id_document_path, 404);

        $disk = Storage::disk(config('filesystems.private_disk'));
        abort_unless($disk->exists($user->id_document_path), 404);

        return $disk->response($user->id_document_path);
    }

    /** Back of the government ID — same private-disk, admin-only pattern as idDocument() above. */
    public function idDocumentBack(User $user): StreamedResponse
    {
        abort_unless($user->id_document_back_path, 404);

        $disk = Storage::disk(config('filesystems.private_disk'));
        abort_unless($disk->exists($user->id_document_back_path), 404);

        return $disk->response($user->id_document_back_path);
    }

    /** The registrant's selfie, checked against the ID photo during review. */
    public function selfie(User $user): StreamedResponse
    {
        abort_unless($user->selfie_path, 404);

        $disk = Storage::disk(config('filesystems.private_disk'));
        abort_unless($disk->exists($user->selfie_path), 404);

        return $disk->response($user->selfie_path);
    }

    /** One of the live face scan's step photos (LivenessEvidence) — same private, admin-only pattern. */
    public function livenessFrame(User $user, int $index): StreamedResponse
    {
        $path = ($user->selfie_liveness_frames ?? [])[$index] ?? null;
        abort_unless(is_string($path) && $path !== '', 404);

        $disk = Storage::disk(config('filesystems.private_disk'));
        abort_unless($disk->exists($path), 404);

        return $disk->response($path);
    }

    /**
     * Streams a rider applicant's driver's license or vehicle OR/CR — same
     * private-disk, admin-only pattern as idDocument() above.
     */
    public function riderDocument(User $user, string $type): StreamedResponse
    {
        $path = match ($type) {
            'license' => $user->drivers_license_path,
            'or_cr'   => $user->vehicle_or_cr_path,
            default   => null,
        };

        abort_unless($path, 404);

        $disk = Storage::disk(config('filesystems.private_disk'));
        abort_unless($disk->exists($path), 404);

        return $disk->response($path);
    }
}
