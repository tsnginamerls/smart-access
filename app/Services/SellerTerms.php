<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\TermsVersion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The Seller Terms and Conditions: which version is current, its text, and
 * publishing a new one.
 *
 *   - Current = the newest published TermsVersion (Admin → Terms). Before the
 *     admin publishes one, the built-in text (lang/{en,bsy}/terms.php) with
 *     config('terms.version') is current.
 *   - Admin text is Markdown, one per language (Bisaya falls back to
 *     English). :rate, :offset, :limit and :restore are filled in from the
 *     live settings, same as the built-in text.
 *   - Publishing a new version means every seller accepts again on their
 *     next visit (EnsureSellerAcceptedTerms compares users.terms_version).
 */
class SellerTerms
{
    public const PLACEHOLDERS = [
        ':rate' => 'default commission rate (%)',
        ':offset' => 'positive reviews needed to clear one negative review',
        ':limit' => 'negative reviews before a sanction',
        ':restore' => 'good reviews that bring back a product hidden by a bad review',
        ':negative' => 'the star ratings that count as negative',
        ':sanctions' => 'the sanctions at the limit (first time, then later)',
    ];

    public static function current(): ?TermsVersion
    {
        return TermsVersion::latest('published_at')->latest('id')->first();
    }

    public static function version(): string
    {
        return self::current()?->version ?? (string) config('terms.version');
    }

    public static function effectiveDate(): Carbon
    {
        return self::current()?->published_at ?? Carbon::parse(config('terms.version'));
    }

    /** The placeholder values from the live settings, worded in $locale (the current language when null). */
    public static function fill(?string $locale = null): array
    {
        $site = SiteSetting::current();
        [$first, $repeat] = SellerReputation::sanctionPolicy($locale);

        return [
            ':rate' => rtrim(rtrim(number_format(Commission::defaultRate(), 2), '0'), '.'),
            ':offset' => (string) $site->reputation_offset_reviews,
            ':limit' => (string) $site->reputation_strike_limit,
            ':restore' => (string) ProductFeedback::restoreCount(),
            ':negative' => SellerReputation::negativeLabel(),
            ':sanctions' => __('reputation.how_limit_terms', ['first' => $first, 'repeat' => $repeat], $locale),
        ];
    }

    /** The admin-published text as safe HTML (raw HTML in the Markdown is stripped), or null when none is published. */
    public static function html(?string $locale = null): ?string
    {
        $terms = self::current();
        if (! $terms) {
            return null;
        }

        $locale ??= app()->getLocale();
        $markdown = $locale === 'bsy' && filled($terms->body_bsy) ? $terms->body_bsy : $terms->body_en;

        return Str::markdown(strtr($markdown, self::fill($locale)), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** The current text as Markdown, to start the admin's editor from. */
    public static function markdown(string $locale): string
    {
        $terms = self::current();
        if ($terms) {
            return $locale === 'bsy' ? ($terms->body_bsy ?? $terms->body_en) : $terms->body_en;
        }

        $lines = [trans('terms.intro', [], $locale), ''];
        foreach (trans('terms.sections', [], $locale) as $section) {
            $lines[] = '## ' . $section['heading'];
            $lines[] = '';
            foreach ($section['items'] as $item) {
                $lines[] = '- ' . $item;
            }
            $lines[] = '';
        }
        $lines[] = trans('terms.contact', [], $locale);

        return implode("\n", $lines);
    }

    /** Publishes a new version; every seller must accept it again. Audit-logged. */
    public static function publish(string $bodyEn, ?string $bodyBsy, string $changeNote, User $admin): TermsVersion
    {
        return DB::transaction(function () use ($bodyEn, $bodyBsy, $changeNote, $admin) {
            $base = now()->toDateString();
            $version = $base;
            for ($n = 2; TermsVersion::where('version', $version)->exists() || $version === config('terms.version'); $n++) {
                $version = "{$base}-{$n}";
            }

            $terms = TermsVersion::create([
                'version' => $version,
                'body_en' => trim($bodyEn),
                'body_bsy' => filled($bodyBsy) ? trim($bodyBsy) : null,
                'change_note' => trim($changeNote),
                'published_by' => $admin->id,
                'published_at' => now(),
            ]);

            AuditService::log('terms.published', "Admin {$admin->name} published Seller Terms and Conditions version {$version}: {$terms->change_note}", $terms, ['version' => $version]);

            return $terms;
        });
    }

    /** Approved sellers who accepted the current version, out of all approved sellers. */
    public static function acceptance(): array
    {
        $version = self::version();
        $sellers = User::where('role', 'seller')->whereHas('seller', fn ($q) => $q->where('lgu_verified', true));

        return [
            'accepted' => (clone $sellers)->where('terms_version', $version)->whereNotNull('terms_accepted_at')->count(),
            'total' => $sellers->count(),
        ];
    }
}
