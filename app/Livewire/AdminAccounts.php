<?php

namespace App\Livewire;

use App\Models\AccountDuplicateFlag;
use App\Models\AccountSanction;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Account Actions (account management + duplicate detection):
 *   - Sanctioned: suspended, banned, removed, or selling-restricted accounts,
 *     each with the one action that undoes it.
 *   - History: every warning/suspension/ban/removal/reinstatement, newest first.
 *   - Possible duplicates: open DuplicateAccountDetector flags.
 * Actions open the shared AdminModerateAccount dialog.
 */
class AdminAccounts extends Component
{
    use WithPagination;

    #[Url(except: 'sanctioned')]
    public string $tab = 'sanctioned';

    public string $search = '';

    public function updatedTab(): void { $this->resetPage(); }
    public function updatedSearch(): void { $this->resetPage(); }

    #[On('account-moderated')]
    public function refreshList(): void {}

    /** "Not a duplicate" — kept as resolved so the pair isn't flagged again. */
    public function resolveFlag(int $flagId): void
    {
        $flag = AccountDuplicateFlag::with(['user', 'matchedUser'])->findOrFail($flagId);
        $flag->update(['resolved_at' => now(), 'resolved_by' => Auth::id()]);

        AuditService::log(
            'account.duplicate_dismissed',
            "Admin marked as not a duplicate: {$flag->user?->name} (#{$flag->user_id}) vs {$flag->matchedUser?->name} (#{$flag->matched_user_id}) — {$flag->label()}",
            $flag->user,
            ['flag_id' => $flag->id]
        );

        $this->dispatch('toast', message: 'Marked as not a duplicate.', type: 'success');
    }

    private function term(): ?string
    {
        return trim($this->search) !== '' ? '%' . mb_strtolower(trim($this->search)) . '%' : null;
    }

    private function matchUser($q, string $term): void
    {
        $q->where(fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$term])
            ->orWhereRaw('LOWER(email) LIKE ?', [$term])
            ->orWhere('phone', 'like', $term));
    }

    public function render()
    {
        $term = $this->term();

        $counts = [
            'sanctioned' => $this->sanctionedQuery()->count(),
            'duplicates' => AccountDuplicateFlag::open()->count(),
        ];

        $rows = match ($this->tab) {
            'history' => AccountSanction::with(['user.seller', 'admin'])
                ->when($term, fn ($q) => $q->whereHas('user', fn ($u) => $this->matchUser($u->withTrashed(), $term)))
                ->latest()
                ->paginate(20),
            'duplicates' => AccountDuplicateFlag::open()
                ->with(['user.seller', 'matchedUser.seller'])
                ->when($term, fn ($q) => $q->whereHas('user', fn ($u) => $this->matchUser($u->withTrashed(), $term)))
                ->latest()
                ->paginate(20),
            default => $this->sanctionedQuery()
                ->with('seller')
                ->when($term, fn ($q) => $this->matchUser($q, $term))
                ->latest('account_status_changed_at')
                ->paginate(20),
        };

        return view('livewire.admin-accounts', compact('rows', 'counts'));
    }

    /** Buyers/sellers who are suspended, banned, removed, or restricted from selling. */
    private function sanctionedQuery()
    {
        return User::withTrashed()
            ->whereIn('role', ['buyer', 'seller'])
            ->where(fn ($q) => $q->where('account_status', '!=', 'active')
                ->orWhereNotNull('deleted_at')
                ->orWhereHas('seller', fn ($s) => $s->whereNotNull('selling_restricted_at')));
    }
}
