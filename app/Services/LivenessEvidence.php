<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * What the live face scan (resources/js/face-scan.js) sends with the
 * selfie: one photo from each random step (liveness_frames[]) and the
 * browser's summary (liveness_result, JSON) — plus the Data Privacy consent
 * (face_scan_consent).
 *
 * All of it is client-reported: a modified browser could fake it. It is
 * evidence the admin looks at next to the ID and the selfie, never an
 * automatic approve or reject (same rule as the face match and ID check).
 *
 * The step photos are private (never a public URL; streamed only through
 * AdminDocumentController::livenessFrame) and deleted by
 * `identity:purge-liveness-frames` KEEP_DAYS after the ID is approved, or
 * once the account is removed.
 */
class LivenessEvidence
{
    public const MIN_FRAMES = 2;

    public const MAX_FRAMES = 3;

    public const KEEP_DAYS = 90;

    public const STEPS = ['blink', 'left', 'right', 'smile'];

    private const DIRECTORY = 'selfies/liveness';

    /**
     * Validation rules. $presence is 'required' (registration — the scan is
     * the only way to give a selfie) or e.g. 'required_with:selfie'.
     */
    public static function rules(string $presence = 'required'): array
    {
        // Optional cases (e.g. required_with:selfie) must allow null — a
        // Livewire form always sends its empty properties.
        $presence = $presence === 'required' ? $presence : "nullable|{$presence}";

        return [
            'liveness_frames' => "{$presence}|array|min:" . self::MIN_FRAMES . '|max:' . self::MAX_FRAMES,
            'liveness_frames.*' => 'file|image|mimes:jpeg,jpg|max:2048',
            'liveness_result' => "{$presence}|string|max:4000|json",
            // `accepted` always runs (it's an implicit rule), so the optional case checks the value instead.
            'face_scan_consent' => $presence === 'required' ? 'accepted' : "{$presence}|in:1,true,on,yes",
        ];
    }

    /** Translated messages for rules(). */
    public static function messages(): array
    {
        return [
            'liveness_frames.required' => __('identity.scan_evidence_required'),
            'liveness_frames.required_with' => __('identity.scan_evidence_required'),
            'liveness_frames.min' => __('identity.scan_evidence_required'),
            'liveness_frames.max' => __('identity.scan_evidence_required'),
            'liveness_result.required' => __('identity.scan_evidence_required'),
            'liveness_result.required_with' => __('identity.scan_evidence_required'),
            'liveness_result.json' => __('identity.scan_evidence_required'),
            'face_scan_consent.accepted' => __('identity.scan_consent_required'),
            'face_scan_consent.required_with' => __('identity.scan_consent_required'),
            'face_scan_consent.in' => __('identity.scan_consent_required'),
        ];
    }

    /**
     * Stores the step photos privately and the summary on the user (replacing
     * any earlier scan's photos).
     *
     * @param  array<UploadedFile>  $frames
     */
    public static function store(User $user, array $frames, ?string $resultJson): void
    {
        self::deleteFrames($user);

        $disk = config('filesystems.private_disk');
        $paths = [];
        foreach (array_slice($frames, 0, self::MAX_FRAMES) as $frame) {
            $paths[] = $frame->store(self::DIRECTORY, $disk);
        }

        $user->forceFill([
            'selfie_liveness_frames' => $paths,
            'selfie_liveness_meta' => self::sanitize($resultJson) + [
                'consented_at' => now()->toIso8601String(),
                'received_at' => now()->toIso8601String(),
            ],
        ])->saveQuietly();
    }

    /**
     * Only the known fields, with sane types and lengths — the browser's
     * JSON is never stored as sent.
     */
    public static function sanitize(?string $json): array
    {
        $data = json_decode((string) $json, true);
        if (! is_array($data)) {
            return [];
        }

        $steps = fn ($v) => array_values(array_unique(array_filter((array) $v, fn ($s) => in_array($s, self::STEPS, true))));
        $int = fn ($v, $max) => is_numeric($v) ? (int) max(0, min($max, $v)) : null;
        $text = fn ($v, $max) => is_string($v) ? mb_substr(strip_tags($v), 0, $max) : null;

        $stepMs = [];
        foreach ((array) ($data['step_ms'] ?? []) as $step => $ms) {
            if (in_array($step, self::STEPS, true) && ($ms = $int($ms, 600000)) !== null) {
                $stepMs[$step] = $ms;
            }
        }
        $issues = [];
        foreach ((array) ($data['issues'] ?? []) as $issue => $count) {
            if (is_string($issue) && preg_match('/^[a-z_]{1,30}$/', $issue) && ($count = $int($count, 100000)) !== null) {
                $issues[$issue] = $count;
            }
            if (count($issues) >= 20) {
                break;
            }
        }

        return array_filter([
            'method' => ($data['method'] ?? null) === 'live' ? 'live' : null,
            'steps' => array_slice($steps($data['steps'] ?? []), 0, 4),
            'passed' => array_slice($steps($data['passed'] ?? []), 0, 4),
            'step_ms' => $stepMs,
            'issues' => $issues,
            'mirrored' => is_bool($data['mirrored'] ?? null) ? $data['mirrored'] : null,
            'total_ms' => $int($data['total_ms'] ?? null, 3600000),
            'started_at' => $text($data['started_at'] ?? null, 40),
            'finished_at' => $text($data['finished_at'] ?? null, 40),
            'model' => $text($data['model'] ?? null, 100),
            'client' => $text($data['client'] ?? null, 300),
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** Deletes the step photos (keeps the summary, noting when they went). */
    public static function purge(User $user): bool
    {
        if (empty($user->selfie_liveness_frames)) {
            return false;
        }

        self::deleteFrames($user);
        $user->forceFill([
            'selfie_liveness_frames' => null,
            'selfie_liveness_meta' => ($user->selfie_liveness_meta ?? []) + ['frames_deleted_at' => now()->toIso8601String()],
        ])->saveQuietly();

        return true;
    }

    /** Accounts whose step photos are due for deletion. */
    public static function dueForPurge()
    {
        return User::withTrashed()
            ->whereNotNull('selfie_liveness_frames')
            ->where(fn ($q) => $q
                ->whereNotNull('deleted_at')
                ->orWhere(fn ($v) => $v->where('id_verification_status', 'verified')
                    ->where('id_verified_at', '<=', now()->subDays(self::KEEP_DAYS))));
    }

    private static function deleteFrames(User $user): void
    {
        $paths = array_filter((array) ($user->selfie_liveness_frames ?? []));
        if ($paths) {
            Storage::disk(config('filesystems.private_disk'))->delete($paths);
        }
    }
}
