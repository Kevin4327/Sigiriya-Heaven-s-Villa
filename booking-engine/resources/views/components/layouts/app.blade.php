<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Nexa Booking Manager' }}</title>
    <link rel="icon" href="/logo.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Nexa Booking">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <script>
        if (localStorage.getItem('nexa_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none !important;}</style>
</head>
@php
    $u = auth()->user();
    $property = \App\Models\Property::first();
    $pendingCount = $property ? \App\Models\Booking::where('property_id', $property->id)->where('status', 'pending')->count() : 0;
    $unallocatedCount = $property ? \App\Models\Booking::where('property_id', $property->id)->whereIn('status', ['pending', 'confirmed'])->whereNull('room_id')->count() : 0;
    $dirtyCount = $property ? \App\Models\Room::where('property_id', $property->id)->whereIn('housekeeping_status', ['dirty', 'inspecting'])->count() : 0;
    $unreadNotifs = $property ? \App\Models\AppNotification::where('property_id', $property->id)->whereNull('read_at')->latest()->limit(6)->get() : collect();
    $unreadNotifCount = $property ? \App\Models\AppNotification::where('property_id', $property->id)->whereNull('read_at')->count() : 0;
    $latestNotifId = $unreadNotifs->first()?->id ?? 0;
    $totalAlertBadge = $unreadNotifCount + ($pendingCount > 0 ? 1 : 0) + ($unallocatedCount > 0 ? 1 : 0) + ($dirtyCount > 0 ? 1 : 0);
@endphp
<body class="h-full font-sans text-slate-800 antialiased"
      x-data="nexaBookingShell({ pollUrl: @js(route('notifications.poll')), initialLatestId: {{ (int) $latestNotifId }} })">
@php

    $navGroups = [
        'Front Desk' => [
            ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Overview', 'roles' => ['admin','manager','receptionist','housekeeping'], 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6'],
            ['route' => 'calendar.index', 'match' => 'calendar.*', 'label' => 'Tape Chart', 'roles' => ['admin','manager','receptionist','housekeeping'], 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['route' => 'bookings.index', 'match' => 'bookings.*', 'label' => 'Bookings', 'badge' => $pendingCount, 'roles' => ['admin','manager','receptionist'], 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
            ['route' => 'notifications.index', 'match' => 'notifications.*', 'label' => 'Notifications', 'badge' => $totalAlertBadge, 'roles' => ['admin','manager','receptionist','housekeeping'], 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ],
        'Inventory & Guests' => [
            ['route' => 'suites.index', 'match' => 'suites.*', 'label' => 'Suites & Categories', 'roles' => ['admin','manager'], 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
            ['route' => 'rooms.index', 'match' => 'rooms.*', 'label' => 'Rooms & Cabanas', 'roles' => ['admin','manager','receptionist','housekeeping'], 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
            ['route' => 'guests.index', 'match' => 'guests.*', 'label' => 'Contacts & Guests', 'roles' => ['admin','manager','receptionist'], 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        ],
        'Finance & Reports' => [
            ['route' => 'payments.index', 'match' => 'payments.*', 'label' => 'Payments & Ledger', 'roles' => ['admin','manager','receptionist'], 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
            ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reports', 'roles' => ['admin','manager'], 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ],
        'Platform & Site' => [
            ['route' => 'site-images.index', 'match' => 'site-images.*', 'label' => 'Website Images', 'roles' => ['admin','manager'], 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['route' => 'channels.index', 'match' => 'channels.*', 'label' => 'Booking.com & Airbnb', 'roles' => ['admin','manager'], 'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
            ['route' => 'email-templates.index', 'match' => 'email-templates.*', 'label' => 'Email Templates', 'roles' => ['admin','manager'], 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            ['route' => 'connect.index', 'match' => 'connect.*', 'label' => 'Frontend API', 'roles' => ['admin'], 'icon' => 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1'],
            ['route' => 'settings.index', 'match' => 'settings.*', 'label' => 'Settings & Staff', 'roles' => ['admin'], 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
        ],
    ];
@endphp

<div class="flex h-dvh overflow-hidden bg-[#f1f5f9]">
    <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-20 bg-slate-900/40 md:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-30 flex w-64 shrink-0 -translate-x-full flex-col border-r border-slate-200/90 bg-white text-slate-700 transition-[transform] duration-200 ease-out md:relative md:w-60 md:translate-x-0"
           :class="{ 'translate-x-0': nav }"
           :style="isDesktop ? ('width:' + (sidebarCollapsed ? 64 : 244) + 'px') : ''">
        <div class="flex h-14 items-center justify-between gap-2 border-b border-slate-200 px-4">
            <div x-show="!isDesktop || !sidebarCollapsed" class="flex items-center gap-2 min-w-0">
                <img src="/logo.png" alt="Sigiri Heaven Villa" class="h-7 w-7 rounded object-contain">
                <span class="rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700">BOOKING</span>
            </div>
            <img x-show="isDesktop && sidebarCollapsed" x-cloak src="/logo.png" alt="SHV" class="mx-auto h-6 w-6 rounded object-contain">
            <button type="button" @click="nav = false" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 md:hidden">&times;</button>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @foreach ($navGroups as $groupLabel => $items)
                @php $visibleItems = array_filter($items, fn($i) => $u->hasAnyRole($i['roles'])); @endphp
                @if (!empty($visibleItems))
                <div>
                    <div x-show="!isDesktop || !sidebarCollapsed" class="mb-1.5 truncate px-3 text-[11px] font-medium text-slate-400">{{ $groupLabel }}</div>
                    <div class="space-y-0.5">
                        @foreach ($visibleItems as $l)
                            @php $active = request()->routeIs($l['match']); @endphp
                            <a href="{{ route($l['route']) }}"
                               @click="if (!isDesktop) nav = false"
                               title="{{ $l['label'] }}"
                               class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-[13px] font-medium transition-colors duration-150 {{ $active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                               :class="isDesktop && sidebarCollapsed ? 'justify-center px-1' : ''">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $l['icon'] }}" />
                                    </svg>
                                    <span x-show="!isDesktop || !sidebarCollapsed" class="truncate">{{ $l['label'] }}</span>
                                </span>
                                @if (!empty($l['badge']))
                                    <span x-show="!isDesktop || !sidebarCollapsed" class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $l['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif
            @endforeach
        </nav>

        @if ($property)
            <div x-show="!isDesktop || !sidebarCollapsed" class="border-t border-slate-200 p-3">
                <a href="{{ route('public.book', $property->slug) }}" target="_blank"
                   class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    <span class="truncate">Live Public Booking Site</span>
                    <span>&#8599;</span>
                </a>
            </div>
        @endif
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-14 shrink-0 items-center gap-2 sm:gap-3 border-b border-slate-200 bg-white px-3 sm:px-4 md:px-6">
            <button class="rounded-md p-2 text-slate-600 hover:bg-slate-100 md:hidden" @click="nav = !nav" aria-label="Menu">&#9776;</button>
            <button type="button" @click="toggleSidebar()" class="hidden md:inline-flex items-center justify-center rounded-md border border-slate-200 px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100" title="Collapse / Expand sidebar">
                <span x-text="sidebarCollapsed ? '»' : '«'"></span>
            </button>

            <form method="GET" action="{{ route('bookings.index') }}" class="min-w-0 max-w-sm flex-1">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search booking ref, guest, phone..." class="input py-1.5 text-sm">
            </form>

            <div class="ml-auto flex items-center gap-2 text-sm">
                <a href="{{ route('calendar.index') }}" class="btn-secondary btn-sm hidden lg:inline-flex">Tape Chart</a>
                @if ($u->hasAnyRole(['admin','manager','receptionist']))
                    <a href="{{ route('bookings.create') }}" class="btn-primary btn-sm hidden sm:inline-flex">+ New Booking</a>
                @endif

                {{-- Notifications & Alerts Bell Icon Only + Count Badge --}}
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50"
                            aria-label="Notifications" title="Notifications & Alerts">
                        <svg class="h-[18px] w-[18px] {{ $totalAlertBadge > 0 ? 'text-slate-800' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if ($totalAlertBadge > 0)
                            <span class="absolute -top-1 -right-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-semibold tabular-nums text-white">
                                {{ $totalAlertBadge > 9 ? '9+' : $totalAlertBadge }}
                            </span>
                        @endif
                    </button>

                    <div x-show="open" x-cloak
                         class="absolute right-0 z-50 mt-2 w-80 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                        <div class="flex items-center justify-between border-b border-slate-200 px-3.5 py-2.5">
                            <span class="text-xs font-semibold text-slate-900">Notifications</span>
                            <a href="{{ route('notifications.index') }}" class="text-[11px] font-medium text-brand-600 hover:underline">View all</a>
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 text-xs">
                            @if ($pendingCount > 0)
                                <a href="{{ route('bookings.index', ['status' => 'pending']) }}" class="block bg-amber-50/70 px-3.5 py-2.5 hover:bg-amber-50">
                                    <div class="font-semibold text-amber-900">{{ $pendingCount }} Pending confirmation(s)</div>
                                    <div class="text-[11px] text-amber-700">Review and confirm</div>
                                </a>
                            @endif
                            @if ($unallocatedCount > 0)
                                <a href="{{ route('calendar.index') }}" class="block bg-amber-50/50 px-3.5 py-2.5 hover:bg-amber-50">
                                    <div class="font-semibold text-amber-900">{{ $unallocatedCount }} Unallocated booking(s)</div>
                                    <div class="text-[11px] text-amber-700">Assign a unit on Tape Chart</div>
                                </a>
                            @endif
                            @if ($dirtyCount > 0)
                                <a href="{{ route('rooms.index') }}" class="block px-3.5 py-2.5 hover:bg-slate-50">
                                    <div class="font-semibold text-slate-900">{{ $dirtyCount }} Room(s) need housekeeping</div>
                                    <div class="text-[11px] text-slate-500">Update cleaning status</div>
                                </a>
                            @endif
                            @forelse ($unreadNotifs as $un)
                                <form method="POST" action="{{ route('notifications.read', $un) }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50">
                                        <div class="font-semibold text-slate-900">{{ $un->title }}</div>
                                        @if ($un->message)
                                            <div class="text-[11px] text-slate-500 truncate">{{ $un->message }}</div>
                                        @endif
                                    </button>
                                </form>
                            @empty
                                @if ($pendingCount === 0 && $unallocatedCount === 0 && $dirtyCount === 0)
                                    <div class="px-3.5 py-5 text-center text-slate-400">All caught up</div>
                                @endif
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Profile Logo Dropdown (Theme Toggle, Sound Alerts & Sign Out live inside) --}}
                <div class="relative" x-data="{ profileOpen: false }" @click.outside="profileOpen = false">
                    <button type="button" @click="profileOpen = !profileOpen"
                            class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2 py-1 hover:bg-slate-50"
                            aria-label="Account menu">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-600 text-[11px] font-semibold text-white">
                            {{ $u->initials() }}
                        </span>
                        <div class="hidden sm:block text-left leading-tight">
                            <div class="text-xs font-medium text-slate-900 max-w-[110px] truncate">{{ $u->name }}</div>
                            <div class="text-[10px] text-brand-700">{{ $u->roleLabel() }}</div>
                        </div>
                        <svg class="h-3.5 w-3.5 text-slate-400 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="profileOpen" x-cloak
                         class="absolute right-0 z-50 mt-2 w-60 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden text-xs">
                        <div class="border-b border-slate-200 px-3.5 py-2.5">
                            <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                            <div class="mt-1 inline-block rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-medium text-brand-700">{{ $u->roleLabel() }}</div>
                        </div>
                        <div class="p-1.5 space-y-0.5">
                            <button type="button" @click="toggleTheme()"
                                    class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-slate-700 hover:bg-slate-100">
                                <span>Appearance</span>
                                <span class="font-medium text-slate-500" x-text="darkMode ? 'Dark' : 'Light'"></span>
                            </button>
                            <button type="button" @click="toggleSound()"
                                    class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-slate-700 hover:bg-slate-100">
                                <span>Sound alerts</span>
                                <span class="font-medium" :class="soundEnabled ? 'text-emerald-600' : 'text-slate-400'" x-text="soundEnabled ? 'On' : 'Muted'"></span>
                            </button>
                            <button type="button" @click="playChime()"
                                    class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-slate-600 hover:bg-slate-100">
                                <span>Test alert chime</span>
                                <span class="text-slate-400">&#9834;</span>
                            </button>
                            <button type="button" x-show="canInstall" x-cloak @click="installApp()"
                                    class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 font-medium text-brand-700 hover:bg-brand-50">
                                <span>Download / Install App</span>
                                <span>&#8681;</span>
                            </button>
                        </div>
                        <div class="border-t border-slate-200 p-1.5">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 font-medium text-rose-600 hover:bg-rose-50">
                                    <span>Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6">
            @if (session('recovery_codes'))
                <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                    <div class="font-semibold">Two-Factor Authentication Enabled — Save Your Recovery Codes</div>
                    <p class="mt-1 text-xs text-amber-800">Store these one-time recovery codes in a safe place in case you lose access to your authenticator app:</p>
                    <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-xs">
                        @foreach (session('recovery_codes') as $rc)
                            <code class="rounded bg-white px-2 py-1 border border-amber-200 text-center select-all">{{ $rc }}</code>
                        @endforeach
                    </div>
                </div>
            @endif
            @if (session('success'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
