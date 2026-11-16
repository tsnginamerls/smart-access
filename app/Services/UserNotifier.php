<?php

namespace App\Services;

use App\Mail\UserNotificationMail;
use App\Models\User;
use Closure;
use Illuminate\Support\Str;

/**
 * Order-tracking and harvest-alert messages: **email first, SMS as backup.**
 *
 * - The user has an email → a short branded email (UserNotificationMail).
 * - No email, or the email fails to send → the same message by SMS, if they
 *   have a phone (phone is required at sign-up; email is optional).
 *
 * Messages come from lang/{en,bsy}/notify.php in the *recipient's* language
 * (users.locale, Bisaya when unset), not the language of whoever triggered
 * them. Float params are money: "₱1,234.00" in email, "P1,234.00" in SMS
 * (the peso sign turns a text into a Unicode SMS: 70 chars per part instead
 * of 160). A param may be a Closure(callable $t, string $locale) for a
 * translated word, e.g. fn ($t) => $t('method_pickup').
 */
class UserNotifier
{
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_SMS = 'sms';

    public function __construct(private SmsService $sms) {}

    /**
     * Sends after the response (Laravel's defer()) so pages never wait on
     * the mail or SMS gateway.
     *
     * @param  array{details?: array<string, string|float>, code?: string, url?: string, cta?: string, extra?: list<string>, both?: bool, email_only?: bool, code_label?: string}  $options
     *         details: notify label key => value; code: highlighted code (email);
     *         url + cta: button; extra: more notify keys appended as sentences;
     *         both: send the email AND the SMS (account sanctions), not SMS only as a backup;
     *         email_only: never fall back to SMS (codes that must arrive by email);
     *         code_label: notify key for the label above the highlighted code.
     */
    public function notify(User $user, string $event, array $params = [], array $options = []): void
    {
        \Illuminate\Support\defer(fn () => $this->deliver($user, $event, $params, $options));
    }

    /**
     * Sends right away and says how it went (used by harvest:notify, which
     * records who was reached).
     *
     * @return self::CHANNEL_*|null  null when nothing could be sent
     */
    public function deliver(User $user, string $event, array $params = [], array $options = []): ?string
    {
        $locale = in_array($user->locale, ['en', 'bsy'], true) ? $user->locale : 'bsy';
        $t = fn (string $key, array $replace = []) => __("notify.{$key}", $replace, $locale);

        $both = (bool) ($options['both'] ?? false);
        $emailed = false;

        if ($user->email) {
            $p = $this->resolve($params, $t, $locale, '₱');

            $mail = new UserNotificationMail(
                subjectLine: $t("{$event}.subject", $p),
                paragraphs: [$t("{$event}.line", $p), ...array_map($t, $options['extra'] ?? [])],
                details: $this->details($options['details'] ?? [], $t),
                code: $options['code'] ?? null,
                codeLabel: isset($options['code']) ? $t($options['code_label'] ?? 'label_pickup_code') : null,
                ctaUrl: $options['url'] ?? null,
                ctaText: isset($options['url']) ? $t($options['cta'] ?? 'cta_view_order') : null,
            );

            if (CodeMailer::send($user->email, $mail, Str::headline($event) . ' notification')) {
                if (! $both) {
                    return self::CHANNEL_EMAIL;
                }
                $emailed = true;
            }
        }

        // email_only: one-time codes that must arrive by email (e.g. the
        // delivery handover code) are never sent by SMS instead.
        if ($user->phone && ! ($options['email_only'] ?? false)) {
            $p = $this->resolve($params, $t, $locale, 'P');
            $text = 'SariLikha: ' . implode(' ', [$t("{$event}.line", $p), ...array_map($t, $options['extra'] ?? [])]);

            if ($this->sms->send($user->phone, $text)) {
                return self::CHANNEL_SMS;
            }
        }

        return $emailed ? self::CHANNEL_EMAIL : null;
    }

    private function resolve(array $params, Closure $t, string $locale, string $currency): array
    {
        return array_map(fn ($v) => match (true) {
            $v instanceof Closure => $v($t, $locale),
            is_float($v)          => $currency . number_format($v, 2),
            default               => (string) $v,
        }, $params);
    }

    /** @return array<string, string> */
    private function details(array $rows, Closure $t): array
    {
        $out = [];
        foreach ($rows as $labelKey => $value) {
            $out[$t($labelKey)] = is_float($value) ? '₱' . number_format($value, 2) : (string) $value;
        }

        return $out;
    }
}
