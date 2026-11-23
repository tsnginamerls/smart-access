<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Keeps a registrant's photos when the form comes back with an error.
 *
 * Browsers can't refill a file input, so one typo (a taken phone number, a
 * short password) used to mean choosing the ID photos and permits again and
 * redoing the live face scan. Now, when registration fails, the files that
 * did arrive are kept on the private disk for this browser session only
 * (registration-uploads/<random token>/), the page reloads them into the
 * same inputs (resources/js/registration-restore.js, via the session-bound
 * `register.saved-upload` route), and the face scan shows as done.
 *
 * Cleared after a successful registration; anything left is deleted after a
 * day (purgeStale(), from identity:purge-liveness-frames).
 */
class RegistrationUploads
{
    public const DIR = 'registration-uploads';

    /** Single-file inputs, per form. The selfie is restored together with the scan photos. */
    public const FIELDS = [
        'buyer' => ['avatar', 'id_document', 'id_document_back', 'selfie'],
        'seller' => ['avatar', 'id_document', 'id_document_back', 'selfie', 'dti_cert', 'sanitary_permit', 'barangay_clearance'],
    ];

    public const FRAMES = 'liveness_frames';

    private const MAX_BYTES = 6 * 1024 * 1024;
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    private static function key(string $form): string
    {
        return 'registration_uploads.' . $form;
    }

    private static function disk()
    {
        return Storage::disk(config('filesystems.private_disk'));
    }

    /** Keeps every acceptable file from this attempt (a newly chosen file replaces the kept one). */
    public static function stash(Request $request, string $form): void
    {
        if (! isset(self::FIELDS[$form]) || ! $request->hasSession()) {
            return;
        }

        $saved = $request->session()->get(self::key($form), []);
        $token = $saved['token'] ?? Str::random(32);
        $files = $saved['files'] ?? [];
        $dir = self::DIR . '/' . $token;

        foreach (self::FIELDS[$form] as $field) {
            $file = $request->file($field);
            if ($file instanceof UploadedFile && self::acceptable($file)) {
                self::delete($files[$field] ?? null);
                $files[$field] = self::put($file, $dir, $field);
            }
        }

        // The scan photos belong to the selfie: keep them only as a set.
        $frames = array_values(array_filter((array) $request->file(self::FRAMES, []), fn ($f) => $f instanceof UploadedFile && self::acceptable($f)));
        if ($frames !== [] && $request->hasFile('selfie')) {
            foreach ($files[self::FRAMES] ?? [] as $old) {
                self::delete($old);
            }
            $files[self::FRAMES] = array_map(fn ($f, $i) => self::put($f, $dir, self::FRAMES . '-' . $i), $frames, array_keys($frames));
        }

        if ($files === []) {
            return;
        }

        // The scan summary that goes with the kept selfie (validated again on submit).
        $result = $request->hasFile('selfie') ? (string) $request->input('liveness_result', '') : ($saved['liveness_result'] ?? '');

        $request->session()->put(self::key($form), [
            'token' => $token, 'files' => $files, 'at' => now()->timestamp,
            'liveness_result' => mb_substr($result, 0, 4000),
        ]);
    }

    /**
     * What the page reloads: field => [{url, name, type}], plus whether the
     * live scan can be shown as done (selfie + its scan photos kept).
     */
    public static function forPage(Request $request, string $form): array
    {
        $files = $request->session()->get(self::key($form) . '.files', []);
        $out = [];
        foreach ($files as $field => $entry) {
            $list = $field === self::FRAMES ? $entry : [$entry];
            foreach ($list as $i => $meta) {
                if (! self::disk()->exists($meta['path'] ?? '')) {
                    continue 2;
                }
                $out[$field][] = [
                    'url' => route('register.saved-upload', ['form' => $form, 'field' => $field, 'index' => $i]),
                    'name' => $meta['name'],
                    'type' => $meta['type'],
                ];
            }
        }

        // A selfie without its scan photos can't be shown as a finished scan.
        if (isset($out['selfie']) !== isset($out[self::FRAMES])) {
            unset($out['selfie'], $out[self::FRAMES]);
        }

        return $out;
    }

    /** The live scan summary kept with the selfie ('' when none). */
    public static function livenessResult(Request $request, string $form): string
    {
        return (string) $request->session()->get(self::key($form) . '.liveness_result', '');
    }

    /** The kept file for this session, or null (another session's files are never reachable). */
    public static function find(Request $request, string $form, string $field, int $index = 0): ?array
    {
        $entry = $request->session()->get(self::key($form) . '.files.' . $field);
        $meta = $field === self::FRAMES ? ($entry[$index] ?? null) : ($index === 0 ? $entry : null);

        return $meta && self::disk()->exists($meta['path']) ? $meta : null;
    }

    public static function stream(array $meta)
    {
        return self::disk()->response($meta['path'], $meta['name'], [
            'Content-Type' => $meta['type'],
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** After a successful registration: the files now belong to the account. */
    public static function forget(Request $request, string $form): void
    {
        $saved = $request->session()->pull(self::key($form));
        if (! empty($saved['token'])) {
            self::disk()->deleteDirectory(self::DIR . '/' . $saved['token']);
        }
    }

    /** Folders older than a day (abandoned registrations). Returns how many were deleted. */
    public static function purgeStale(): int
    {
        $disk = self::disk();
        $cutoff = now()->subDay()->timestamp;
        $deleted = 0;
        foreach ($disk->directories(self::DIR) as $dir) {
            $times = array_map(fn ($f) => $disk->lastModified($f), $disk->files($dir));
            if ($times === [] || max($times) < $cutoff) {
                $disk->deleteDirectory($dir);
                $deleted++;
            }
        }

        return $deleted;
    }

    private static function acceptable(UploadedFile $file): bool
    {
        return $file->isValid() && $file->getSize() <= self::MAX_BYTES && in_array($file->getMimeType(), self::TYPES, true);
    }

    private static function put(UploadedFile $file, string $dir, string $name): array
    {
        $ext = $file->guessExtension() ?: 'bin';

        return [
            'path' => self::disk()->putFileAs($dir, $file, $name . '.' . $ext),
            'name' => $file->getClientOriginalName() ?: $name . '.' . $ext,
            'type' => $file->getMimeType(),
        ];
    }

    private static function delete(?array $meta): void
    {
        if ($meta && ! empty($meta['path'])) {
            self::disk()->delete($meta['path']);
        }
    }
}
