<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('shms.app_name') . ' — ' . __('shms.app_subtitle'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
                            mono: ['JetBrains Mono', 'monospace'],
                        },
                        colors: {
                            navy: { 950: '#071426', 900: '#0B1F3A', 800: '#132D52' },
                            teal: { 700: '#0F766E', 600: '#0D9488', 500: '#14B8A6' },
                        }
                    }
                }
            }
        </script>
    @endif
    <style>
        /* Slim, consistent scrollbars for inner scroll panels (queues, drawers, tables) */
        .overflow-y-auto, .overflow-x-auto { scrollbar-width: thin; scrollbar-color: #CBD5E1 transparent; }
        .overflow-y-auto::-webkit-scrollbar, .overflow-x-auto::-webkit-scrollbar { width: 6px; height: 6px; }
        .overflow-y-auto::-webkit-scrollbar-thumb, .overflow-x-auto::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
        .overflow-y-auto::-webkit-scrollbar-track, .overflow-x-auto::-webkit-scrollbar-track { background: transparent; }
        @media print {
            aside, header, nav.mobile-nav, .no-print { display: none !important; }
            body, .app-shell, .app-main { height: auto !important; overflow: visible !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="h-full bg-[#F8FAFC] text-slate-900 font-sans antialiased">
@php
    $authUser = auth()->user();
    $role = $authUser->roleEnum();
    $scopeSvc = app(\App\Services\CentreScopeService::class);
    $accessibleCentres = $authUser ? $scopeSvc->accessibleCentres($authUser) : collect();
    $activeCentreSession = session('active_centre_id', 'all');
    $unreadCount = $authUser ? $authUser->systemNotifications()->whereNull('read_at')->count() : 0;
    $locale = app()->getLocale();
    $navLink = fn (bool $active) => 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] transition ' . ($active ? 'bg-[#0D9488] text-white font-semibold shadow-2xs' : 'text-slate-300 hover:bg-white/8 hover:text-white font-medium');
@endphp

<div class="app-shell min-h-screen lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row">
    {{-- Fixed Software Left Sidebar --}}
    <aside class="hidden lg:flex lg:w-56 xl:w-60 lg:flex-col bg-[#0F172A] text-slate-200 border-r border-slate-800 shrink-0">
        <div class="h-13 px-4 bg-[#09101F] border-b border-white/8 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-md bg-[#0D9488] text-white font-extrabold flex items-center justify-center text-sm">+</div>
                <span class="font-bold text-sm text-white tracking-tight">{{ __('shms.app_name') }}</span>
            </a>
            <span class="text-[10px] font-mono font-semibold px-1.5 py-0.5 rounded bg-white/8 text-teal-400">EMR</span>
        </div>

        <nav class="flex-1 px-2.5 py-3 space-y-1 overflow-y-auto">
            @include('layouts.partials.nav-links')
        </nav>

        <div class="p-3 border-t border-white/8 bg-[#09101F]/70 text-xs shrink-0">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-semibold text-white truncate text-xs">{{ $authUser->name }}</div>
                    <div class="text-[11px] text-teal-400 truncate">{{ $authUser->roleLabel($locale) }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" title="{{ __('shms.sign_out') }}" class="px-2.5 py-1.5 rounded-md bg-white/8 hover:bg-red-500/80 text-slate-200 hover:text-white text-[11px] font-semibold transition cursor-pointer">
                        {{ __('shms.sign_out') }}
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace Column --}}
    <div class="flex-1 flex flex-col min-w-0 lg:h-screen lg:overflow-hidden pb-24 lg:pb-0 shms-safe-bottom">
        {{-- Compact 52px Topbar --}}
        <header class="h-13 bg-white border-b border-slate-200/90 px-3 sm:px-5 flex items-center justify-between gap-2 shrink-0 z-30">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="lg:hidden flex items-center gap-2">
                    <button type="button" onclick="toggleShmsMobileDrawer(true)" aria-label="Open Menu"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-[#0F172A] text-white hover:bg-slate-800 cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>

                @if($authUser->isGlobalRole() || $accessibleCentres->count() > 1)
                    <form method="POST" action="{{ route('context.centre') }}" class="min-w-0">
                        @csrf
                        <select name="centre_id" onchange="this.form.submit()" class="max-w-[180px] sm:max-w-[230px] text-xs font-semibold bg-slate-100 hover:bg-slate-200/70 border border-slate-200 rounded-md px-2.5 py-1.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0D9488] truncate cursor-pointer">
                            <option value="all" @selected($activeCentreSession === 'all')>
                                {{ __('shms.all_centres') }} ({{ $accessibleCentres->count() }})
                            </option>
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}" @selected((string)$activeCentreSession === (string)$c->id)>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @elseif($accessibleCentres->isNotEmpty())
                    <span class="inline-flex items-center gap-1.5 max-w-[180px] sm:max-w-[220px] truncate text-xs font-semibold bg-slate-100 border border-slate-200 text-slate-800 px-2.5 py-1.5 rounded-md">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">{{ $accessibleCentres->first()->name }}</span>
                    </span>
                @endif

                @if($role !== \App\Enums\UserRole::Cook)
                    <form method="GET" action="{{ route('clients.index') }}" class="hidden sm:flex items-center relative max-w-xs w-full">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input id="globalClientSearch" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shms.search_clients') }}"
                               class="w-full text-xs bg-slate-50 border border-slate-200 rounded-md pl-8 pr-7 py-1.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                        <kbd class="hidden md:inline-block absolute right-2 text-[10px] font-mono text-slate-400 border border-slate-200 rounded px-1">/</kbd>
                    </form>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0">
                {{-- Clean Bilingual Switcher (EN Default First) --}}
                <form method="POST" action="{{ route('context.locale') }}" class="inline-flex rounded-md bg-slate-100 p-0.5 border border-slate-200">
                    @csrf
                    <button type="submit" name="locale" value="en" class="px-2 py-0.5 text-[11px] font-bold rounded transition cursor-pointer {{ $locale === 'en' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">EN</button>
                    <button type="submit" name="locale" value="sw" class="px-2 py-0.5 text-[11px] font-bold rounded transition cursor-pointer {{ $locale === 'sw' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">SW</button>
                </form>

                <a href="{{ route('dashboard') }}#alerts-feed" class="inline-flex items-center gap-1 px-2 py-1 rounded-md border text-xs font-semibold {{ $unreadCount > 0 ? 'bg-red-50 border-red-200 text-red-700' : 'bg-white border-slate-200 text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="font-mono text-[11px]">{{ $unreadCount }}</span>
                </a>

                <span class="hidden md:inline-flex items-center px-2 py-1 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $authUser->roleLabel($locale) }}
                </span>
            </div>
        </header>

        {{-- Contextual Module Sub-Tabs --}}
        @include('layouts.partials.section-tabs')

        {{-- Scrollable Software Canvas --}}
        <main class="app-main flex-1 overflow-y-auto px-4 lg:px-6 py-5">
            @if(session('success') || session('error') || $errors->any())
                <div class="mb-4 space-y-2 no-print">
                    @if(session('success'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-2.5 rounded-lg text-xs font-semibold flex items-center justify-between">
                            <span>&#10003; {{ session('success') }}</span>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="bg-red-50 border border-red-200 text-red-800 px-3.5 py-2.5 rounded-lg text-xs font-semibold">
                            &#9888; {{ session('error') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="bg-red-50 border border-red-200 text-red-800 px-3.5 py-2.5 rounded-lg text-xs">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Compact Mobile Bottom Bar --}}
<nav class="mobile-nav lg:hidden fixed bottom-0 inset-x-0 z-40 bg-[#0F172A] text-slate-300 border-t border-slate-800 grid grid-cols-4 text-[10.5px] font-semibold pb-[env(safe-area-inset-bottom)]">
    <a href="{{ route('dashboard') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('dashboard') ? 'text-teal-400' : '' }}">
        <span>&#9635;</span><span>{{ __('shms.nav_dashboard') }}</span>
    </a>
    @if($role === \App\Enums\UserRole::Cook)
        <a href="{{ route('kitchen.meals') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('kitchen.*') ? 'text-teal-400' : '' }}">
            <span>&#9783;</span><span>{{ __('shms.nav_meals') }}</span>
        </a>
        <a href="{{ route('inventory.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('inventory.*') ? 'text-teal-400' : '' }}">
            <span>&#9638;</span><span>{{ __('shms.nav_inventory') }}</span>
        </a>
    @elseif($role === \App\Enums\UserRole::Accountant)
        <a href="{{ route('billing.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('billing.*') ? 'text-teal-400' : '' }}">
            <span>$</span><span>{{ __('shms.nav_billing') }}</span>
        </a>
        <a href="{{ route('requisitions.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('requisitions.*') ? 'text-teal-400' : '' }}">
            <span>&#9745;</span><span>{{ __('shms.nav_requisitions') }}</span>
        </a>
    @elseif($role === \App\Enums\UserRole::Nurse)
        <a href="{{ route('clients.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('clients.*') ? 'text-teal-400' : '' }}">
            <span>&#9787;</span><span>{{ __('shms.nav_clients') }}</span>
        </a>
        <a href="{{ route('clinical.nurse') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('clinical.nurse*') ? 'text-teal-400' : '' }}">
            <span>+</span><span>MAR</span>
        </a>
    @elseif($role->isClinical() || $role === \App\Enums\UserRole::ProgramManager)
        <a href="{{ route('clients.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('clients.*') ? 'text-teal-400' : '' }}">
            <span>&#9787;</span><span>{{ __('shms.nav_clients') }}</span>
        </a>
        <a href="{{ $role === \App\Enums\UserRole::Doctor ? route('clinical.doctor') : route('clinical.psychologist') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('clinical.*') ? 'text-teal-400' : '' }}">
            <span>+</span><span>{{ __('shms.nav_clinical') }}</span>
        </a>
    @else
        <a href="{{ route('clients.index') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('clients.*') ? 'text-teal-400' : '' }}">
            <span>&#9787;</span><span>{{ __('shms.nav_clients') }}</span>
        </a>
        <a href="{{ route('operations.roll-call') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('operations.*') ? 'text-teal-400' : '' }}">
            <span>&#10003;</span><span>{{ __('shms.nav_house_ops') }}</span>
        </a>
    @endif
    <a href="{{ route('reports.hub') }}" class="py-2 flex flex-col items-center justify-center gap-0.5 {{ request()->routeIs('reports.*') ? 'text-teal-400' : '' }}">
        <span>&#9776;</span><span>{{ __('shms.nav_reports') }}</span>
    </a>
</nav>

{{-- Mobile Navigation Slide-Over Drawer --}}
<div id="mobile-menu-drawer" class="lg:hidden fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="toggleShmsMobileDrawer(false)" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <aside class="relative w-64 max-w-[82vw] h-full bg-[#0F172A] text-slate-200 flex flex-col shadow-2xl">
        <div class="h-13 px-4 bg-[#09101F] border-b border-white/8 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-md bg-[#0D9488] text-white font-extrabold flex items-center justify-center text-sm">+</div>
                <div>
                    <div class="font-bold text-white text-xs leading-none">{{ __('shms.app_name') }}</div>
                    <div class="text-[10px] text-teal-400 mt-0.5">{{ $authUser->roleLabel($locale) }}</div>
                </div>
            </div>
            <button type="button" onclick="toggleShmsMobileDrawer(false)" aria-label="Close Menu" class="px-2 py-1 rounded bg-white/10 hover:bg-white/20 text-white text-xs font-bold cursor-pointer">&#10005;</button>
        </div>

        @if($role !== \App\Enums\UserRole::Cook)
            <form method="GET" action="{{ route('clients.index') }}" class="p-2.5 border-b border-white/8">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shms.search_clients') }}"
                       class="w-full text-xs bg-white/10 text-white placeholder-slate-400 border border-white/15 rounded-md px-2.5 py-1.5 focus:bg-white focus:text-slate-900 focus:outline-none">
            </form>
        @endif

        <nav class="flex-1 px-2.5 py-3 space-y-1 overflow-y-auto">
            @include('layouts.partials.nav-links')
        </nav>

        <div class="p-3 border-t border-white/8 bg-[#09101F]/80 text-xs">
            <div class="font-semibold text-white truncate">{{ $authUser->name }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="w-full py-1.5 px-3 rounded-md bg-red-600/85 hover:bg-red-600 text-white font-semibold transition cursor-pointer">
                    {{ __('shms.sign_out') }}
                </button>
            </form>
        </div>
    </aside>
</div>

<script>
    function toggleShmsMobileDrawer(open) {
        const drawer = document.getElementById('mobile-menu-drawer');
        if (!drawer) return;
        drawer.classList.toggle('hidden', !open);
    }

    function openShmsDrawer(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeShmsDrawer(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    function openShmsConfirm(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeShmsConfirm(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            toggleShmsMobileDrawer(false);
            document.querySelectorAll('[data-shms-drawer]').forEach(el => el.classList.add('hidden'));
        }
        if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            const search = document.getElementById('globalClientSearch');
            if (search) {
                e.preventDefault();
                search.focus();
            }
        }
    });
</script>

    @stack('scripts')
</body>
</html>
