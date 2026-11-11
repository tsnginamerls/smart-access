{{-- Admin-only flags next to a buyer/seller in lists: account status
     (suspended/banned), selling restriction, reputation strikes, face-match
     result and open duplicate flags. Renders nothing for a clean account. --}}
@props(['user', 'seller' => null])

@php
    $seller ??= $user?->isSeller() ? $user->seller : null;
    $badges = [];
    if ($user) {
        if ($user->isBanned()) {
            $badges[] = ['Banned', 'danger'];
        } elseif ($user->isSuspended()) {
            $badges[] = ['Suspended' . ($user->suspended_until ? ' until ' . $user->suspended_until->format('M j') : ''), 'danger'];
        }
        if ($seller?->isSellingRestricted()) {
            $badges[] = ['Selling restricted', 'warning'];
        }
        if ($user->face_match_status === 'mismatch') {
            $badges[] = ['Face mismatch', 'danger'];
        } elseif ($user->face_match_status === 'no_face') {
            $badges[] = ['No face found', 'warning'];
        }
        // Lists preload this with withCount() — one query for the page, not one per row.
        $dupes = $user->open_duplicate_flags_count
            ?? \App\Models\AccountDuplicateFlag::open()->where('user_id', $user->id)->count();
        if ($dupes) {
            $badges[] = ['Possible duplicate', 'warning', route('admin.accounts', ['tab' => 'duplicates'])];
        }
    }
@endphp

@if($badges)
    <div {{ $attributes->class('flex flex-wrap gap-1') }}>
        @foreach($badges as $badge)
            @if(isset($badge[2]))
                <a href="{{ $badge[2] }}" onclick="event.stopPropagation()" class="sm-hit rounded-full hover:underline" title="See the matching account"><x-ui.badge :tone="$badge[1]" size="xs">{{ $badge[0] }} →</x-ui.badge></a>
            @else
                <x-ui.badge :tone="$badge[1]" size="xs">{{ $badge[0] }}</x-ui.badge>
            @endif
        @endforeach
    </div>
@endif
