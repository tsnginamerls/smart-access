<?php

namespace App\Services;

use App\Models\AccountDuplicateFlag;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Duplicate account detection (panel revision): one person, one account per
 * role (a seller who also buys keeps one buyer and one seller account).
 *
 * Blocked at registration (registrationErrors()) — sure signs of a second
 * account for the same role:
 *   - the phone number in any format (09…, +639…, 639…);
 *   - the same email inbox (case, Gmail dots and "+tags" ignored);
 *   - the same government ID number;
 *   - the exact same ID photo or selfie file.
 *
 * Flagged for the admin (scan()) — likely, but not certain:
 *   - the same face in the selfie (face descriptor distance < 0.45);
 *   - the same full name in the same town;
 *   - a seller with the same stall name in the same town.
 * Flags show on the review screens and Admin → Account Actions, where the
 * admin decides ("Not a duplicate" or moderate the account).
 */
class DuplicateAccountDetector
{
    /** Stricter than face-api's 0.6 "same person": two different accounts need strong evidence. */
    public const SAME_FACE_DISTANCE = 0.45;

    /**
     * Validation errors for a new registration (or an ID update from the
     * profile, with $exceptUserId = that account), keyed by form field.
     *
     * The full name counts as taken when another account of the same kind has
     * exactly that name (case, spacing, dots and accents ignored) — unless the
     * person ticked "I'm a different person with the same name"
     * (`name_is_different`); the scan then flags the pair for the admin.
     *
     * @param  array{phone?: string, email?: ?string, id_number?: ?string, name?: ?string, name_is_different?: mixed}  $data
     * @return array<string, string>
     */
    public static function registrationErrors(array $data, string $role, ?UploadedFile $idFront = null, ?UploadedFile $selfie = null, ?int $exceptUserId = null): array
    {
        $errors = [];
        $roleWord = __('identity.role_' . ($role === 'seller' ? 'seller' : 'buyer'));

        $phoneOwner = ! empty($data['phone']) ? User::findByPhone($data['phone']) : null;
        if ($phoneOwner && $phoneOwner->id !== $exceptUserId) {
            $errors['phone'] = __('identity.duplicate_phone');
        }

        if (! empty($data['email']) && self::emailInboxTaken($data['email'], $exceptUserId)) {
            $errors['email'] = __('identity.duplicate_email');
        }

        $sameRole = fn () => self::sameRoleQuery($role)->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId));

        if (! empty($data['name']) && empty($data['name_is_different']) && self::nameTaken($data['name'], $role, $exceptUserId)) {
            $errors['name'] = __('identity.duplicate_name', ['role' => $roleWord]);
        }

        if (($number = self::normalizeIdNumber($data['id_number'] ?? null)) !== null
            && $sameRole()->where('id_number_normalized', $number)->exists()) {
            $errors['id_number'] = __('identity.duplicate_id_number', ['role' => $roleWord]);
        }

        if ($idFront && ($hash = self::fileHash($idFront)) && $sameRole()->where('id_document_hash', $hash)->exists()) {
            $errors['id_document'] = __('identity.duplicate_id_photo', ['role' => $roleWord]);
        }

        if ($selfie && ($hash = self::fileHash($selfie)) && $sameRole()->where('selfie_hash', $hash)->exists()) {
            $errors['selfie'] = __('identity.duplicate_selfie', ['role' => $roleWord]);
        }

        return $errors;
    }

    /**
     * Records the identity fingerprints of a new account (normalized ID
     * number, file hashes, face check from the registration page) and
     * raises flags. Never throws — registration must not fail on this.
     */
    public static function recordRegistration(User $user, ?UploadedFile $idFront, ?UploadedFile $selfie, array $face = []): void
    {
        try {
            $descriptor = self::parseDescriptor($face['descriptor'] ?? null);
            $status = in_array($face['status'] ?? null, ['match', 'mismatch', 'no_face', 'unchecked'], true) ? $face['status'] : null;
            $score = is_numeric($face['score'] ?? null) ? max(0, min(100, (float) $face['score'])) : null;

            $user->forceFill([
                'id_number_normalized' => self::normalizeIdNumber($user->id_number),
                'id_document_hash' => $idFront ? self::fileHash($idFront) : null,
                'selfie_hash' => $selfie ? self::fileHash($selfie) : null,
                'face_match_status' => $status,
                'face_match_score' => $status === 'match' || $status === 'mismatch' ? $score : null,
                'face_match_source' => $status ? 'registration' : null,
                'face_checked_at' => $status ? now() : null,
                'face_descriptor' => $descriptor ? json_encode($descriptor) : null,
                // Live face scan (face-scan.js): "passed", else the selfie was uploaded.
                'liveness_status' => array_key_exists('liveness', $face) ? ($face['liveness'] === 'passed' ? 'passed' : 'not_done') : null,
                'liveness_checked_at' => array_key_exists('liveness', $face) ? now() : null,
                // ID details check (id-check.js) from the registration page.
                ...self::idCheckFields($face),
            ])->saveQuietly();

            self::scan($user);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** @return array<string, mixed> the id_ocr_* columns for a registration-page ID check, if one ran */
    private static function idCheckFields(array $face): array
    {
        $valid = ['match', 'mismatch', 'unreadable', 'unchecked'];
        if (! array_key_exists('id_ocr', $face)) {
            return [];
        }

        return [
            'id_ocr_status' => in_array($face['id_ocr'], $valid, true) ? $face['id_ocr'] : 'unchecked',
            'id_name_status' => in_array($face['id_name'] ?? null, $valid, true) ? $face['id_name'] : 'unchecked',
            'id_ocr_source' => 'registration',
            'id_ocr_checked_at' => now(),
        ];
    }

    /** Raises flags for $user against every other account of the same role. Returns how many are new. */
    public static function scan(User $user): int
    {
        $new = 0;
        $flag = function (User $other, string $reason, ?string $detail = null, ?float $score = null) use ($user, &$new) {
            if ($other->id === $user->id) {
                return;
            }
            $row = AccountDuplicateFlag::firstOrCreate(
                ['user_id' => $user->id, 'matched_user_id' => $other->id, 'reason' => $reason],
                ['detail' => $detail, 'score' => $score],
            );
            if ($row->wasRecentlyCreated) {
                $new++;
            }
        };

        $role = $user->isSeller() ? 'seller' : 'buyer';
        $others = fn () => self::sameRoleQuery($role)->where('id', '!=', $user->id);

        // Hard signals that predate this check (older accounts) are flagged too.
        if ($user->id_number_normalized) {
            $others()->where('id_number_normalized', $user->id_number_normalized)->get()
                ->each(fn ($o) => $flag($o, 'same_id_number', $user->id_number));
        }
        if ($user->id_document_hash) {
            $others()->where('id_document_hash', $user->id_document_hash)->get()->each(fn ($o) => $flag($o, 'same_id_photo'));
        }
        if ($user->selfie_hash) {
            $others()->where('selfie_hash', $user->selfie_hash)->get()->each(fn ($o) => $flag($o, 'same_selfie'));
        }

        $name = self::normalizeName($user->name);
        $town = $user->municipality ?? $user->seller?->municipality;
        if ($name !== '' && $town) {
            $others()->where(fn ($q) => $q->where('municipality', $town)->orWhereHas('seller', fn ($s) => $s->where('municipality', $town)))
                ->get(['id', 'name'])
                ->filter(fn ($o) => self::normalizeName($o->name) === $name)
                ->each(fn ($o) => $flag($o, 'same_name_town', $town));
        }

        // Exactly the same full name elsewhere: registration only lets that
        // through when the person says they're someone else — the admin checks.
        $key = self::nameKey((string) $user->name);
        if (mb_strlen($key) >= 3) {
            $others()->whereRaw('LOWER(name) LIKE ?', ['%' . explode(' ', $key)[0] . '%'])->get(['id', 'name', 'municipality'])
                ->filter(fn ($o) => self::nameKey((string) $o->name) === $key && (! $town || $o->municipality !== $town))
                ->each(fn ($o) => $flag($o, 'same_name'));
        }

        if ($user->isSeller() && $user->seller?->business_name && $user->seller->municipality) {
            $stall = self::normalizeName($user->seller->business_name);
            Seller::where('municipality', $user->seller->municipality)->where('user_id', '!=', $user->id)->with('user')->get()
                ->filter(fn ($s) => $s->user && ! $s->user->trashed() && self::normalizeName((string) $s->business_name) === $stall)
                ->each(fn ($s) => $flag($s->user, 'same_business', $s->business_name));
        }

        $mine = self::parseDescriptor($user->face_descriptor);
        if ($mine) {
            $others()->whereNotNull('face_descriptor')->get(['id', 'face_descriptor'])
                ->each(function ($o) use ($mine, $flag) {
                    $theirs = self::parseDescriptor($o->face_descriptor);
                    if ($theirs && ($d = self::distance($mine, $theirs)) < self::SAME_FACE_DISTANCE) {
                        $flag($o, 'same_face', 'face distance ' . round($d, 3), round(100 / (1 + exp(($d - 0.6) * 12)), 1));
                    }
                });
        }

        if ($new > 0) {
            AuditService::log('account.duplicate_flagged', "{$new} possible duplicate(s) flagged for {$user->name} (#{$user->id})", $user);
        }

        return $new;
    }

    /** "1234-5678 90" → "1234567890"; null when empty. */
    public static function normalizeIdNumber(?string $number): ?string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $number));

        return $clean === '' ? null : $clean;
    }

    /** The inbox an address delivers to: lower-case, "+tag" dropped, Gmail dots dropped. */
    public static function normalizeEmail(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $local = explode('+', $local, 2)[0];
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return "{$local}@{$domain}";
    }

    public static function emailInboxTaken(string $email, ?int $exceptUserId = null): bool
    {
        $target = self::normalizeEmail($email);
        $domain = explode('@', $target, 2)[1] ?? '';
        $domains = $domain === 'gmail.com' ? ['gmail.com', 'googlemail.com'] : [$domain];

        return User::withTrashed()
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->where(fn ($q) => collect($domains)->each(fn ($d) => $q->orWhereRaw('LOWER(email) LIKE ?', ['%@' . $d])))
            ->pluck('email')
            ->contains(fn ($existing) => $existing && self::normalizeEmail($existing) === $target);
    }

    private static function sameRoleQuery(string $role)
    {
        return User::query()
            ->where('role', $role === 'seller' ? 'seller' : 'buyer')
            ->when($role !== 'seller', fn ($q) => $q->where(fn ($w) => $w->where('is_rider', false)->orWhereNull('is_rider')));
    }

    private static function normalizeName(string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(Str::ascii($name))));
    }

    /** "Juan Dela Cruz", "juan  dela cruz", "Juan Dela-Cruz." → "juan dela cruz" (letters and spaces only). */
    public static function nameKey(string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z ]/', ' ', self::normalizeName($name))));
    }

    /** Another account of the same kind already has exactly this full name. */
    public static function nameTaken(string $name, string $role, ?int $exceptUserId = null): bool
    {
        $key = self::nameKey($name);
        if (mb_strlen($key) < 3) {
            return false;
        }
        // Narrow with the first word in SQL, compare the full key in PHP.
        $first = explode(' ', $key)[0];

        return self::sameRoleQuery($role)
            ->when($exceptUserId, fn ($q) => $q->where('id', '!=', $exceptUserId))
            ->whereRaw('LOWER(name) LIKE ?', ['%' . $first . '%'])
            ->pluck('name')
            ->contains(fn ($other) => self::nameKey((string) $other) === $key);
    }

    private static function fileHash(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();

        return $path && is_file($path) ? hash_file('sha256', $path) : null;
    }

    /** @return list<float>|null a 128-number face descriptor, or null if malformed */
    public static function parseDescriptor(mixed $value): ?array
    {
        $values = is_string($value) ? json_decode($value, true) : $value;
        if (! is_array($values) || count($values) !== 128) {
            return null;
        }
        foreach ($values as $v) {
            if (! is_numeric($v) || abs((float) $v) > 10) {
                return null;
            }
        }

        return array_map('floatval', array_values($values));
    }

    private static function distance(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $i => $v) {
            $sum += ($v - $b[$i]) ** 2;
        }

        return sqrt($sum);
    }
}
