<?php

namespace App\Livewire;

use App\Models\TermsVersion;
use App\Services\SellerTerms;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Admin → Terms & Conditions: edit the Seller Terms and Conditions (Markdown,
 * English + Bisaya) and publish a new version — every seller then accepts
 * it again on their next visit. Shows how many approved sellers accepted
 * the current version and every earlier version (App\Services\SellerTerms).
 */
class AdminTerms extends Component
{
    public string $bodyEn = '';
    public string $bodyBsy = '';
    public string $changeNote = '';

    public ?int $viewing = null;

    public function mount(): void
    {
        $this->bodyEn = SellerTerms::markdown('en');
        $this->bodyBsy = SellerTerms::markdown('bsy');
    }

    public function publish(): void
    {
        $this->validate([
            'bodyEn' => 'required|string|min:200|max:60000',
            'bodyBsy' => 'nullable|string|max:60000',
            'changeNote' => 'required|string|min:10|max:255',
        ], [
            'bodyEn.min' => 'The English text looks too short to be the full terms.',
            'changeNote.required' => 'Say what changed — sellers are asked to accept again.',
            'changeNote.min' => 'Say what changed in a few more words.',
        ]);

        $terms = SellerTerms::publish($this->bodyEn, $this->bodyBsy, $this->changeNote, Auth::user());

        $this->changeNote = '';
        $this->dispatch('toast', message: "Version {$terms->version} published. Sellers will be asked to accept it on their next visit.", type: 'success');
    }

    public function toggleView(int $id): void
    {
        $this->viewing = $this->viewing === $id ? null : $id;
    }

    public function render()
    {
        return view('livewire.admin-terms', [
            'currentVersion' => SellerTerms::version(),
            'effective' => SellerTerms::effectiveDate(),
            'acceptance' => SellerTerms::acceptance(),
            'versions' => TermsVersion::with('publisher')->latest('published_at')->latest('id')->get(),
            'placeholders' => SellerTerms::PLACEHOLDERS,
            'fill' => SellerTerms::fill('en'),
        ]);
    }
}
