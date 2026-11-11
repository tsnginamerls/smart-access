<?php

namespace App\Services;

use App\Models\AccountSanction;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Account management (panel revision): the one place that warns, suspends,
 * bans, removes, reinstates or restores a buyer/seller account, and that
 * restricts or restores a seller's selling. Every action:
 *   - is written to account_sanctions (the history shown to admins),
 *   - is audit-logged,
 *   - tells the person (email first, SMS backup — UserNotifier) in their own
 *     language, quoting the violated rule and the reason.
 *
 * Blocking takes effect immediately: API tokens are revoked here, and
 * EnsureAccountIsActive signs out a web session on its next request.
 * Admin accounts can't be moderated (and nobody can moderate themselves).
 */
class AccountModeration
{
    /**
     * Terms and Conditions violations an action can cite. Keys are stored;
     * labels are translated in lang/{en,bsy}/account.php → violation_<key>.
     */
    public const VIOLATIONS = [
        'product_quality', 'misrepresentation', 'seller_misconduct', 'fraud',
        'prohibited_items', 'fake_reviews', 'harassment', 'duplicate_account',
        'order_abuse', 'negative_reviews', 'other',
    ];

    public function __construct(private UserNotifier $notifier) {}

    /** English label for admin screens (the person is told in their own language). */
    public static function violationLabel(?string $violation): string
    {
        return $violation ? ucfirst(__("notify.violation_{$violation}", [], 'en')) : '—';
    }

    public function warn(User $user, string $violation, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($user, $admin);

        $sanction = $this->record($user, 'warning', $violation, $reason, null, $admin);
        $this->tell($user, 'account_warning', $violation, $reason);

        return $sanction;
    }

    /** $until null = until an admin reinstates the account. */
    public function suspend(User $user, ?Carbon $until, string $violation, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($user, $admin);

        if ($until !== null && $until->isPast()) {
            throw new InvalidArgumentException('A suspension must end in the future.');
        }

        return DB::transaction(function () use ($user, $until, $violation, $reason, $admin) {
            $user->forceFill([
                'account_status' => 'suspended',
                'suspended_until' => $until,
                'account_status_reason' => $reason,
                'account_status_changed_at' => now(),
            ])->save();
            $this->signOut($user);

            $sanction = $this->record($user, 'suspend', $violation, $reason, $until, $admin);
            $this->tell($user, $until ? 'account_suspended_until' : 'account_suspended', $violation, $reason, $until);

            return $sanction;
        });
    }

    public function ban(User $user, string $violation, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($user, $admin);

        return DB::transaction(function () use ($user, $violation, $reason, $admin) {
            $user->forceFill([
                'account_status' => 'banned',
                'suspended_until' => null,
                'account_status_reason' => $reason,
                'account_status_changed_at' => now(),
            ])->save();
            $this->signOut($user);

            $sanction = $this->record($user, 'ban', $violation, $reason, null, $admin);
            $this->tell($user, 'account_banned', $violation, $reason);

            return $sanction;
        });
    }

    /**
     * Removes the account (soft delete — orders, reviews and the history stay
     * intact, and an admin can restore it). A removed account can't sign in
     * and a removed seller's products disappear from the storefront
     * (Product::scopeListed() only shows sellers whose account exists).
     */
    public function remove(User $user, string $violation, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($user, $admin);

        return DB::transaction(function () use ($user, $violation, $reason, $admin) {
            // Told first: once deleted the person can't be looked up for it.
            $this->tell($user, 'account_removed', $violation, $reason);
            $sanction = $this->record($user, 'remove', $violation, $reason, null, $admin);

            $user->forceFill(['account_status_reason' => $reason, 'account_status_changed_at' => now()])->save();
            $this->signOut($user);
            $user->delete();

            return $sanction;
        });
    }

    /** Lifts a suspension or ban. */
    public function reinstate(User $user, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($user, $admin);

        $user->forceFill([
            'account_status' => 'active',
            'suspended_until' => null,
            'account_status_reason' => null,
            'account_status_changed_at' => now(),
        ])->save();

        $sanction = $this->record($user, 'reinstate', null, $reason, null, $admin);
        $this->tell($user, 'account_reinstated', null, $reason);

        return $sanction;
    }

    /** Brings back a removed (soft-deleted) account, active. */
    public function restore(User $user, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($user, $admin);

        $user->restore();
        $user->forceFill([
            'account_status' => 'active',
            'suspended_until' => null,
            'account_status_reason' => null,
            'account_status_changed_at' => now(),
        ])->save();

        $sanction = $this->record($user, 'restore', null, $reason, null, $admin);
        $this->tell($user, 'account_reinstated', null, $reason);

        return $sanction;
    }

    /**
     * Hides every listing of the seller while they can still sign in, fulfil
     * open orders and talk to buyers. Used automatically by SellerReputation
     * ($admin = null) and by admins.
     */
    public function restrictSelling(Seller $seller, string $violation, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($seller->user, $admin);

        $seller->forceFill(['selling_restricted_at' => now(), 'selling_restriction_reason' => $reason])->save();

        $sanction = $this->record($seller->user, 'restrict_selling', $violation, $reason, null, $admin);
        $this->tell($seller->user, 'selling_restricted', $violation, $reason);

        return $sanction;
    }

    public function liftSellingRestriction(Seller $seller, string $reason, ?User $admin): AccountSanction
    {
        $this->guard($seller->user, $admin);

        $seller->forceFill(['selling_restricted_at' => null, 'selling_restriction_reason' => null])->save();

        $sanction = $this->record($seller->user, 'lift_selling_restriction', null, $reason, null, $admin);
        $this->tell($seller->user, 'selling_restored', null, $reason);

        return $sanction;
    }

    /**
     * A suspension whose end date has passed goes back to active (recorded,
     * not announced — the person simply can sign in again). Called on sign-in
     * and by EnsureAccountIsActive; returns true when it changed anything.
     */
    public static function expireIfDue(User $user): bool
    {
        if ($user->account_status !== 'suspended' || $user->suspended_until === null || $user->suspended_until->isFuture()) {
            return false;
        }

        $user->forceFill([
            'account_status' => 'active',
            'suspended_until' => null,
            'account_status_reason' => null,
            'account_status_changed_at' => now(),
        ])->save();

        AccountSanction::create([
            'user_id' => $user->id, 'action' => 'reinstate', 'reason' => 'Suspension period ended.', 'automatic' => true,
        ]);

        return true;
    }

    private function guard(?User $user, ?User $admin): void
    {
        if (! $user) {
            throw new InvalidArgumentException('That account no longer exists.');
        }
        if ($user->isAdmin()) {
            throw new InvalidArgumentException('Admin accounts cannot be moderated.');
        }
        if ($admin && $admin->id === $user->id) {
            throw new InvalidArgumentException('You cannot moderate your own account.');
        }
    }

    private function record(User $user, string $action, ?string $violation, string $reason, ?Carbon $until, ?User $admin): AccountSanction
    {
        $sanction = AccountSanction::create([
            'user_id' => $user->id,
            'action' => $action,
            'violation' => $violation,
            'reason' => $reason,
            'until' => $until,
            'admin_id' => $admin?->id,
            'automatic' => $admin === null,
        ]);

        $who = $admin ? "Admin {$admin->name}" : 'System';
        $what = $sanction->label() . ($until ? ' until ' . $until->format('M j, Y g:i A') : '');
        AuditService::log(
            "account.{$action}",
            "{$who}: {$what} — {$user->name} (#{$user->id}, {$user->roleLabel()})" . ($violation ? " for {$violation}" : '') . ". Reason: {$reason}",
            $user,
            ['user_id' => $user->id, 'violation' => $violation, 'until' => $until?->toIso8601String(), 'automatic' => $admin === null]
        );

        return $sanction;
    }

    /** Revokes API tokens; the web session is ended by EnsureAccountIsActive. */
    private function signOut(User $user): void
    {
        $user->tokens()->delete();
        $user->forceFill(['remember_token' => null])->saveQuietly();
    }

    private function tell(User $user, string $event, ?string $violation, string $reason, ?Carbon $until = null): void
    {
        $this->notifier->notify($user, $event, [
            'violation' => fn ($t) => $violation ? $t('violation_' . $violation) : '',
            'reason' => $reason,
            'date' => $until ? $until->timezone(config('app.timezone'))->format('M j, Y g:i A') : '',
        ], ['url' => route('terms'), 'cta' => 'cta_read_terms', 'both' => true]); // email AND SMS
    }
}
