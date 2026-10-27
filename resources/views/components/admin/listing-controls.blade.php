{{-- Admin → Products & Stock: a listing's review status, rule problems
     (ListingReview::qualityIssues) and Approve / Reject. --}}
@props(['product', 'duplicates' => [], 'rejectingId' => null])

@php
    $issues = \App\Services\ListingReview::qualityIssues($product, $duplicates);
    $status = $product->listing_status;
@endphp

<div {{ $attributes->class('mt-1.5 space-y-1.5') }}>
    <div class="flex flex-wrap items-center gap-1">
        @if($status !== 'approved')
            <x-ui.badge size="xs" :tone="$status === 'rejected' ? 'danger' : 'warning'">{{ $status === 'rejected' ? 'Not approved' : 'Waiting for review' }}</x-ui.badge>
        @endif
        @if($product->isHiddenByFeedback())
            <x-ui.badge size="xs" tone="danger">Hidden: bad review</x-ui.badge>
        @endif
        @foreach($issues as $issue)
            <x-ui.badge size="xs" tone="danger">{{ \App\Services\ListingReview::ISSUES[$issue] }}</x-ui.badge>
        @endforeach
        <a href="{{ route('products.show', $product) }}" target="_blank" class="text-[11px] font-semibold text-brand-700 underline">Preview</a>
    </div>
    @if($status === 'rejected' && $product->listing_note)
        <p class="text-[11px] text-danger-700 leading-snug">“{{ $product->listing_note }}”</p>
    @endif
    <div class="flex flex-wrap gap-1.5">
        @if($status !== 'approved')
            <button type="button" wire:click="approveListing({{ $product->id }})" wire:loading.attr="disabled" wire:target="approveListing({{ $product->id }})"
                    class="min-h-[36px] px-3 rounded-xl bg-success-600 text-white text-xs font-semibold hover:bg-success-700 disabled:opacity-60">Approve listing</button>
        @endif
        @if($status !== 'rejected' && $rejectingId !== $product->id)
            <button type="button" wire:click="startReject({{ $product->id }})"
                    class="min-h-[36px] px-3 rounded-xl border border-danger-200 text-danger-700 text-xs font-semibold hover:bg-danger-50">{{ $status === 'approved' ? 'Unlist…' : 'Reject…' }}</button>
        @endif
    </div>
    @if($rejectingId === $product->id)
        <form wire:submit="rejectListing" class="space-y-2">
            <textarea wire:model="rejectNote" rows="2" placeholder="What should the seller fix? e.g. Use a real photo of your product, not one from the internet."
                      class="w-full rounded-xl border border-danger-200 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-danger-200"></textarea>
            @error('rejectNote') <p class="text-[11px] text-danger-600">{{ $message }}</p> @enderror
            <div class="flex gap-1.5">
                <button type="submit" class="min-h-[36px] px-3 rounded-xl bg-danger-600 text-white text-xs font-semibold">Send to seller</button>
                <button type="button" wire:click="$set('rejectingId', null)" class="min-h-[36px] px-3 rounded-xl border border-stone-200 text-stone-600 text-xs font-semibold">Cancel</button>
            </div>
        </form>
    @endif
</div>
