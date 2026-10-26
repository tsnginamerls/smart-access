<?php

namespace App\Livewire;

use App\Models\AccountSanction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AccountModeration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The "Moderate account" dialog (account management). Mounted once on the
 * admin Buyers, Sellers and Account Actions pages; any of them opens it with
 * `$dispatch('moderate-account', { userId, action })`. Everything it does
 * goes through AccountModeration, which records, audits and notifies.
 */
class AdminModerateAccount extends Component
{
    /** Suspension lengths offered, in days ('custom' = pick a date, 'indefinite' = until reinstated). */
    public const DURATIONS = ['3', '7', '14', '30', 'custom', 'indefinite'];

    public ?int $userId = null;
    public string $action = 'warning';
    public string $duration = '7';
    public string $customUntil = '';
    public string $violation = 'product_quality';
    public string $reason = '';

    #[On('moderate-account')]
    public function open(int $userId, ?string $action = null): void
    {
        $this->resetErrorBag();
        $this->userId = $userId;
        $this->reason = '';
        $this->duration = '7';
        $this->customUntil = '';
        $this->violation = 'product_quality';

        $user = $this->user();
        $this->action = $action && in_array($action, $this->allowedActions($user), true)
            ? $action
            : ($this->allowedActions($user)[0] ?? 'warning');
    }

    public function close(): void
    {
        $this->userId = null;
    }

    public function submit(AccountModeration $moderation): void
    {
        $user = $this->user();
        if (! $user) {
            $this->close();
            return;
        }

        $restoring = in_array($this->action, ['reinstate', 'restore', 'lift_selling_restriction'], true);

        $this->validate([
            'action' => 'required|in:' . implode(',', $this->allowedActions($user)),
            'violation' => $restoring ? 'nullable' : 'required|in:' . implode(',', AccountModeration::VIOLATIONS),
            'reason' => 'required|string|min:10|max:500',
            'duration' => $this->action === 'suspend' ? 'required|in:' . implode(',', self::DURATIONS) : 'nullable',
            'customUntil' => $this->action === 'suspend' && $this->duration === 'custom' ? 'required|date|after:now' : 'nullable',
        ], [
            'reason.min' => 'Please explain the reason in at least 10 characters — the account owner will read it.',
            'customUntil.after' => 'The suspension must end in the future.',
        ]);

        $admin = Auth::user();
        $reason = trim($this->reason);

        try {
            match ($this->action) {
                'warning' => $moderation->warn($user, $this->violation, $reason, $admin),
                'suspend' => $moderation->suspend($user, $this->until(), $this->violation, $reason, $admin),
                'ban' => $moderation->ban($user, $this->violation, $reason, $admin),
                'remove' => $moderation->remove($user, $this->violation, $reason, $admin),
                'reinstate' => $moderation->reinstate($user, $reason, $admin),
                'restore' => $moderation->restore($user, $reason, $admin),
                'restrict_selling' => $moderation->restrictSelling($user->seller, $this->violation, $reason, $admin),
                'lift_selling_restriction' => $moderation->liftSellingRestriction($user->seller, $reason, $admin),
            };
        } catch (\InvalidArgumentException $e) {
            $this->addError('action', $e->getMessage());
            return;
        }

        $label = (new AccountSanction(['action' => $this->action]))->label();
        $this->dispatch('toast', message: "{$label}: {$user->name}. They have been notified.", type: $restoring ? 'success' : 'warning');
        $this->dispatch('account-moderated', userId: $user->id);
        $this->close();
    }

    /** Actions that make sense for this account right now, most common first. */
    public function allowedActions(?User $user): array
    {
        if (! $user || $user->isAdmin()) {
            return [];
        }

        if ($user->trashed()) {
            return ['restore'];
        }

        $actions = $user->isBlocked() ? ['reinstate'] : ['warning', 'suspend'];
        if (! $user->isBanned()) {
            $actions[] = 'ban';
        }
        $actions[] = 'remove';

        if ($user->isSeller() && $user->seller && ! $user->isBlocked()) {
            $actions[] = $user->seller->isSellingRestricted() ? 'lift_selling_restriction' : 'restrict_selling';
        }

        return $actions;
    }

    private function until(): ?Carbon
    {
        return match ($this->duration) {
            'indefinite' => null,
            'custom' => Carbon::parse($this->customUntil, config('app.timezone'))->endOfDay(),
            default => now()->addDays((int) $this->duration),
        };
    }

    private function user(): ?User
    {
        return $this->userId ? User::withTrashed()->with('seller')->find($this->userId) : null;
    }

    public function render()
    {
        $user = $this->user();
        $summary = null;

        if ($user) {
            $open = ['pending', 'confirmed', 'ready'];
            $summary = [
                'open_buyer_orders' => Order::where('buyer_id', $user->id)->whereIn('status', $open)->count(),
                'open_seller_orders' => $user->seller
                    ? OrderItem::where('seller_id', $user->seller->id)->whereHas('order', fn ($q) => $q->whereIn('status', $open))->distinct('order_id')->count('order_id')
                    : 0,
                'history' => $user->sanctions()->with('admin')->take(5)->get(),
            ];
        }

        return view('livewire.admin-moderate-account', [
            'user' => $user,
            'summary' => $summary,
            'actions' => $this->allowedActions($user),
        ]);
    }
}
