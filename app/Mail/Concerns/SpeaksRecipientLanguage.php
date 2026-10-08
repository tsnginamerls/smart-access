<?php

namespace App\Mail\Concerns;

/**
 * Account emails are written in the recipient's language (users.locale,
 * Bisaya when unset) — the same rule as UserNotifier — not the language of
 * the admin who clicked Approve. Texts live in lang/{en,bsy}/notify.php.
 * Expects a public `$user` property on the mailable.
 */
trait SpeaksRecipientLanguage
{
    public function recipientLocale(): string
    {
        return $this->user->notificationLocale();
    }

    protected function t(string $key, array $replace = []): string
    {
        return __("notify.{$key}", $replace, $this->recipientLocale());
    }
}
