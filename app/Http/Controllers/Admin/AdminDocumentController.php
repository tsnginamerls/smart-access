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
     * file, since it's stored on the private 'local' disk, not the public
     * one, and is never referenced by a public URL anywhere in the app.
     */
    public function idDocument(User $user): StreamedResponse
    {
        abort_unless($user->id_document_path, 404);
        abort_unless(Storage::disk('local')->exists($user->id_document_path), 404);

        return Storage::disk('local')->response($user->id_document_path);
    }
}
