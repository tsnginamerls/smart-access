@php
    $groups = [
        [
            'label' => null,
            'links' => [
                ['route' => 'seller.dashboard', 'label' => 'Dashboard', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>'],
                ['route' => 'seller.notifications', 'label' => 'Notifications', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>'],
            ],
        ],
        [
            'label' => 'Catalog',
            'links' => [
                ['route' => 'seller.products',        'label' => 'My Products', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>'],
                ['route' => 'seller.products.create', 'label' => 'Add Product',  'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>'],
                ['route' => 'seller.orders',          'label' => 'Orders',       'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>'],
            ],
        ],
        [
            'label' => 'Insights',
            'links' => [
                ['route' => 'seller.trends',  'label' => 'Analytics',      'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>'],
                ['route' => 'seller.profile', 'label' => 'My Profile',     'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>'],
            ],
        ],
    ];
@endphp

@foreach($groups as $group)
    @if($group['label'])
        <div class="px-3 pt-4 pb-1">
            <p class="text-[10px] font-semibold uppercase tracking-widest text-stone-600">{{ $group['label'] }}</p>
        </div>
    @endif
    @foreach($group['links'] as $link)
        @php $active = request()->routeIs($link['route']); @endphp
        <a href="{{ route($link['route']) }}" wire:navigate
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150
                  {{ $active
                      ? 'bg-orange-600 text-white shadow-sm'
                      : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
            <svg class="w-4 h-4 shrink-0 {{ $active ? 'text-white' : 'text-stone-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                {!! $link['icon'] !!}
            </svg>
            <span class="flex-1 truncate">{{ $link['label'] }}</span>
            @if($active)
                <span class="w-1.5 h-1.5 rounded-full bg-white/70 shrink-0"></span>
            @endif
        </a>
    @endforeach
@endforeach
