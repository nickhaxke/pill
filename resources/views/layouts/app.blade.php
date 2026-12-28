<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F172A">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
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
                            navy: { 950: '#071426', 900: '#0F172A', 800: '#132D52' },
                            teal: { 700: '#0F766E', 600: '#0D9488', 500: '#14B8A6' },
                        }
                    }
                }
            }
        </script>
    @endif
    <style>
        .overflow-y-auto, .overflow-x-auto { scrollbar-width: thin; scrollbar-color: #CBD5E1 transparent; }
        .overflow-y-auto::-webkit-scrollbar, .overflow-x-auto::-webkit-scrollbar { width: 6px; height: 6px; }
        .overflow-y-auto::-webkit-scrollbar-thumb, .overflow-x-auto::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
        .overflow-y-auto::-webkit-scrollbar-track, .overflow-x-auto::-webkit-scrollbar-track { background: transparent; }
        #shmsTopProgress { position: fixed; top: 0; left: 0; height: 2px; width: 0; background: #0D9488; z-index: 100; transition: width .2s ease; opacity: 0; }
        #shmsTopProgress.active { opacity: 1; width: 80%; }
        body.shms-scroll-locked { overflow: hidden; }
        @media print {
            aside, header, nav.mobile-nav, .no-print, #shmsTopProgress { display: none !important; }
            body, .app-shell, .app-main { height: auto !important; overflow: visible !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="h-full bg-[#F8FAFC] text-slate-900 font-sans antialiased">
<div id="shmsTopProgress" aria-hidden="true"></div>
@php
    $authUser = auth()->user();
    $role = $authUser ? $authUser->roleLabel() : '';
    $scopeSvc = app(\App\Services\CentreScopeService::class);
    $accessibleCentres = $authUser ? $scopeSvc->accessibleCentres($authUser) : collect();
    $activeCentreSession = session('active_centre_id', 'all');
    $latestNotifications = $authUser ? $authUser->systemNotifications()->latest()->limit(5)->get() : collect();
    $unreadCount = $authUser ? $authUser->systemNotifications()->whereNull('read_at')->count() : 0;
    $locale = app()->getLocale();
    $brandSummary = app(\App\Services\CompanyProfileService::class)->brandSummary();
    $navTree = $authUser ? app(\App\Support\NavigationRegistry::class)->forUser($authUser, request()) : null;
    $canSearchClients = $navTree ? isset($navTree['effective_permissions']['clients.view']) : false;
    $navLink = fn (bool $active) => 'relative flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] transition ' . ($active ? 'bg-[#0D9488] text-white font-semibold shadow-2xs before:content-[""] before:absolute before:left-0 before:top-1.5 before:bottom-1.5 before:w-0.5 before:rounded-full before:bg-white' : 'text-slate-300 hover:bg-white/8 hover:text-white font-medium');
    $mobileNavItem = fn (bool $active) => 'relative py-2 px-1 flex flex-col items-center justify-center gap-0.5 rounded-lg mx-0.5 ' . ($active ? 'text-teal-300 bg-white/8' : 'text-slate-400 hover:text-slate-200');
@endphp

<div class="app-shell min-h-screen lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row">
    {{-- Fixed Software Left Sidebar --}}
    <aside class="hidden lg:flex lg:w-56 xl:w-60 lg:flex-col bg-[#0F172A] text-slate-200 border-r border-slate-800 shrink-0">
        <div class="h-13 px-4 bg-[#09101F] border-b border-white/8 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                @if(!empty($brandSummary['logo_url']))
                    <img src="{{ $brandSummary['logo_url'] }}" alt="{{ $brandSummary['name'] }}" class="w-8 h-8 rounded-md bg-white p-0.5 object-contain shrink-0">
                @else
                    <div class="w-7 h-7 rounded-md bg-[#0D9488] text-white font-extrabold flex items-center justify-center text-sm shrink-0" aria-hidden="true">+</div>
                @endif
                <span class="font-bold text-sm text-white tracking-tight truncate">{{ __('shms.app_name') }}</span>
            </a>
            <span class="text-[10px] font-mono font-semibold px-1.5 py-0.5 rounded bg-white/8 text-teal-400 shrink-0">{{ __('shms.emr_badge') }}</span>
        </div>

        <nav class="flex-1 px-2.5 py-3 space-y-1 overflow-y-auto" aria-label="{{ __('shms.navigation') }}">
            @include('layouts.partials.nav-links', ['navTree' => $navTree, 'navPrefix' => 'desktop'])
        </nav>

        <div class="p-3 border-t border-white/8 bg-[#09101F]/70 text-xs shrink-0">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-semibold text-white truncate text-xs">{{ $authUser->name }}</div>
                    <div class="text-[11px] text-teal-400 truncate">{{ $authUser->roleLabel($locale) }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" title="{{ __('shms.sign_out') }}" class="px-2.5 py-1.5 rounded-md bg-white/8 hover:bg-red-500/80 text-slate-200 hover:text-white text-[11px] font-semibold transition cursor-pointer min-h-[36px]">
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
                    <button type="button" onclick="toggleShmsMobileDrawer(true)" aria-label="{{ __('shms.open_menu') }}" aria-expanded="false" aria-controls="mobile-menu-drawer"
                            class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-[#0F172A] text-white hover:bg-slate-800 cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>

                @if($authUser->isGlobalRole() || $accessibleCentres->count() > 1)
                    <form method="POST" action="{{ route('context.centre') }}" class="min-w-0">
                        @csrf
                        <select name="centre_id" onchange="this.form.submit()" aria-label="{{ __('shms.centre') }}" class="max-w-[150px] sm:max-w-[230px] text-xs font-semibold bg-slate-100 hover:bg-slate-200/70 border border-slate-200 rounded-md px-2.5 py-1.5 text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0D9488] truncate cursor-pointer">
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
                    <span class="inline-flex items-center gap-1.5 max-w-[150px] sm:max-w-[220px] truncate text-xs font-semibold bg-slate-100 border border-slate-200 text-slate-800 px-2.5 py-1.5 rounded-md">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">{{ $accessibleCentres->first()->name }}</span>
                    </span>
                @endif

                @if($canSearchClients)
                    <div class="hidden sm:block relative max-w-xs w-full">
                        <form method="GET" action="{{ route('clients.index') }}" id="globalSearchForm" class="flex items-center relative" role="search">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input id="globalClientSearch" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shms.search_clients') }}" autocomplete="off"
                                   aria-label="{{ __('shms.search_clients') }}"
                                   class="w-full text-xs bg-slate-50 border border-slate-200 rounded-md pl-8 pr-7 py-1.5 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                            <kbd class="hidden md:inline-block absolute right-2 text-[10px] font-mono text-slate-400 border border-slate-200 rounded px-1">/</kbd>
                        </form>
                        <div id="globalSearchResults" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-50 overflow-hidden max-h-80 overflow-y-auto"></div>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('context.locale') }}" class="inline-flex rounded-md bg-slate-100 p-0.5 border border-slate-200">
                    @csrf
                    <button type="submit" name="locale" value="en" class="px-2 py-0.5 text-[11px] font-bold rounded transition cursor-pointer {{ $locale === 'en' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">{{ __('shms.lang_en_code') }}</button>
                    <button type="submit" name="locale" value="sw" class="px-2 py-0.5 text-[11px] font-bold rounded transition cursor-pointer {{ $locale === 'sw' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">{{ __('shms.lang_sw_code') }}</button>
                </form>

                <div class="relative">
                    <button type="button" onclick="toggleShmsNotifications()" aria-expanded="false" aria-controls="shmsNotificationsPanel" aria-label="{{ __('shms.nav_alerts') }}"
                            class="relative inline-flex items-center gap-1 px-2 py-1 rounded-md border text-xs font-semibold min-h-[34px] {{ $unreadCount > 0 ? 'bg-red-50 border-red-200 text-red-700' : 'bg-white border-slate-200 text-slate-500 hover:text-slate-800' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span class="font-mono text-[11px]">{{ $unreadCount }}</span>
                    </button>
                    <div id="shmsNotificationsPanel" class="hidden absolute right-0 mt-1.5 w-72 bg-white border border-slate-200 rounded-xl shadow-xl z-50 overflow-hidden">
                        <div class="px-3 py-2 border-b border-slate-100 text-[11px] font-bold text-slate-700 bg-slate-50">{{ __('shms.nav_alerts') }}</div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                            @forelse($latestNotifications as $notification)
                                <div class="px-3 py-2 text-xs {{ $notification->read_at ? 'opacity-70' : 'bg-teal-50/40' }}">
                                    <div class="font-semibold text-slate-800">{{ $notification->title }}</div>
                                    @if($notification->message)<div class="text-slate-500 mt-0.5">{{ $notification->message }}</div>@endif
                                    <div class="text-[10px] text-slate-400 mt-1">{{ $notification->created_at?->format('d M Y, H:i') }}</div>
                                </div>
                            @empty
                                <div class="px-3 py-5 text-center text-xs text-slate-500">{{ __('shms.no_data') }}</div>
                            @endforelse
                        </div>
                        <a href="{{ route('dashboard') }}#alerts-feed" class="block px-3 py-2 text-center text-[11px] font-semibold text-[#0F766E] hover:bg-slate-50 border-t border-slate-100">{{ __('shms.view_all') }}</a>
                    </div>
                </div>

                <span class="hidden md:inline-flex items-center px-2 py-1 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $authUser->roleLabel($locale) }}
                </span>
            </div>
        </header>

        {{-- Scrollable Software Canvas --}}
        <main class="app-main flex-1 overflow-y-auto px-4 lg:px-6 py-4">
            @if(session('success') || session('error') || $errors->any())
                <div class="mb-4 space-y-2 no-print" role="status" aria-live="polite">
                    @if(session('success'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-2.5 rounded-lg text-xs font-semibold flex items-center justify-between gap-3">
                            <span class="inline-flex items-center gap-2"><svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="bg-red-50 border border-red-200 text-red-800 px-3.5 py-2.5 rounded-lg text-xs font-semibold flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                            {{ session('error') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="bg-red-50 border border-red-200 text-red-800 px-3.5 py-2.5 rounded-lg text-xs">
                            <div class="font-semibold mb-1">{{ __('shms.validation_summary') }}</div>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            @include('layouts.partials.breadcrumbs')

            @yield('content')
        </main>
    </div>
</div>

{{-- Mobile Bottom Navigation (Derived from Centralized NavigationRegistry) --}}
@php
    $mobileItems = $navTree ? $navTree['mobile_quick'] : [];
@endphp
<nav class="mobile-nav lg:hidden fixed bottom-0 inset-x-0 z-40 bg-[#0F172A] text-slate-300 border-t border-slate-800 flex items-stretch text-[10px] font-semibold pb-[env(safe-area-inset-bottom)] no-print" aria-label="{{ __('shms.navigation') }}">
    @foreach($mobileItems as $item)
        <a href="{{ $item['url'] }}" class="{{ $mobileNavItem((bool) $item['active']) }} flex-1 min-w-0" @if($item['active']) aria-current="page" @endif>
            {!! \App\Support\NavigationRegistry::iconSvg($item['icon'], 'w-5 h-5') !!}
            <span class="truncate max-w-full">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>

{{-- Global confirmation dialog used by data-confirm forms and programmatic actions --}}
<x-confirm-dialog id="shmsGlobalConfirm"
                  title="{{ __('shms.confirm') }}"
                  confirmLabel="{{ __('shms.confirm') }}"
                  cancelLabel="{{ __('shms.cancel') }}"
                  confirmVariant="primary">
    <p id="shmsGlobalConfirmMessage" class="text-sm text-slate-600 leading-relaxed"></p>
</x-confirm-dialog>

{{-- Mobile Navigation Slide-Over Drawer --}}
<div id="mobile-menu-drawer" class="lg:hidden fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-label="{{ __('shms.navigation') }}" aria-hidden="true">
    <button type="button" onclick="toggleShmsMobileDrawer(false)" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px] cursor-default" aria-label="{{ __('shms.close') }}" tabindex="-1"></button>
    <aside class="relative w-72 max-w-[85vw] h-full bg-[#0F172A] text-slate-200 flex flex-col shadow-2xl">
        <div class="h-13 px-4 bg-[#09101F] border-b border-white/8 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                @if(!empty($brandSummary['logo_url']))
                    <img src="{{ $brandSummary['logo_url'] }}" alt="{{ $brandSummary['name'] }}" class="w-8 h-8 rounded-md bg-white p-0.5 object-contain shrink-0">
                @else
                    <div class="w-7 h-7 rounded-md bg-[#0D9488] text-white font-extrabold flex items-center justify-center text-sm shrink-0" aria-hidden="true">+</div>
                @endif
                <div class="min-w-0">
                    <div class="font-bold text-white text-xs leading-none truncate">{{ __('shms.app_name') }}</div>
                    <div class="text-[10px] text-teal-400 mt-0.5 truncate">{{ $authUser->roleLabel($locale) }}</div>
                </div>
            </div>
            <button type="button" onclick="toggleShmsMobileDrawer(false)" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-md bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        @if($canSearchClients)
            <form method="GET" action="{{ route('clients.index') }}" class="p-2.5 border-b border-white/8">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shms.search_clients') }}"
                       class="w-full text-xs bg-white/10 text-white placeholder-slate-400 border border-white/15 rounded-md px-2.5 py-2 focus:bg-white focus:text-slate-900 focus:outline-none">
            </form>
        @endif

        @if($authUser->isGlobalRole() || $accessibleCentres->count() > 1)
            <form method="POST" action="{{ route('context.centre') }}" class="p-2.5 border-b border-white/8">
                @csrf
                <label class="block text-[10px] uppercase font-bold text-slate-400 mb-1">{{ __('shms.centre') }}</label>
                <select name="centre_id" onchange="this.form.submit()" class="w-full text-xs bg-white/10 text-white border border-white/15 rounded-md px-2.5 py-2">
                    <option value="all" @selected($activeCentreSession === 'all')>{{ __('shms.all_centres') }} ({{ $accessibleCentres->count() }})</option>
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected((string)$activeCentreSession === (string)$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif

        <nav class="flex-1 px-2.5 py-3 space-y-1 overflow-y-auto" aria-label="{{ __('shms.navigation') }}">
            @include('layouts.partials.nav-links', ['navTree' => $navTree, 'navPrefix' => 'mobile'])
        </nav>

        <div class="p-3 border-t border-white/8 bg-[#09101F]/80 text-xs">
            <div class="font-semibold text-white truncate">{{ $authUser->name }}</div>
            <div class="text-[11px] text-teal-400 truncate mb-2">{{ $authUser->roleLabel($locale) }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full py-2 px-3 rounded-md bg-red-600/85 hover:bg-red-600 text-white font-semibold transition cursor-pointer min-h-[36px]">
                    {{ __('shms.sign_out') }}
                </button>
            </form>
        </div>
    </aside>
</div>

<script>
(function () {
    const FOCUSABLE = 'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';
    let activeDrawer = null;
    let activeDialog = null;
    let drawerReturnFocus = null;
    let dialogReturnFocus = null;

    function focusables(container) {
        return Array.from(container.querySelectorAll(FOCUSABLE)).filter(el => el.offsetParent !== null);
    }

    function trapFocus(e, container) {
        if (e.key !== 'Tab' || !container) return;
        const items = focusables(container);
        if (!items.length) { e.preventDefault(); return; }
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    function syncScrollLock() {
        const locked = !!activeDrawer || !!activeDialog || !document.getElementById('mobile-menu-drawer')?.classList.contains('hidden');
        document.body.classList.toggle('shms-scroll-locked', locked);
    }

    window.openShmsDrawer = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (activeDrawer && activeDrawer !== el) closeShmsDrawer(activeDrawer.id, true);
        drawerReturnFocus = document.activeElement;
        el.classList.remove('hidden');
        el.setAttribute('aria-hidden', 'false');
        activeDrawer = el;
        const trigger = document.querySelector('[onclick*="openShmsDrawer(\'' + id + '\')"]');
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
        syncScrollLock();
        const first = focusables(el)[0];
        (first || el.querySelector('[data-shms-drawer-close]') || el).focus?.();
        if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
        const onKey = (e) => trapFocus(e, el);
        el._shmsFocusTrap = onKey;
        el.addEventListener('keydown', onKey);
    };

    window.closeShmsDrawer = function (id, skipRestore) {
        const el = document.getElementById(id);
        if (!el) return;
        if (el._shmsFocusTrap) { el.removeEventListener('keydown', el._shmsFocusTrap); el._shmsFocusTrap = null; }
        el.classList.add('hidden');
        el.setAttribute('aria-hidden', 'true');
        if (activeDrawer === el) activeDrawer = null;
        const trigger = document.querySelector('[onclick*="openShmsDrawer(\'' + id + '\')"]');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        syncScrollLock();
        if (!skipRestore && drawerReturnFocus && document.contains(drawerReturnFocus)) {
            drawerReturnFocus.focus();
            drawerReturnFocus = null;
        }
    };

    window.openShmsConfirm = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        dialogReturnFocus = document.activeElement;
        el.classList.remove('hidden');
        el.setAttribute('aria-hidden', 'false');
        activeDialog = el;
        syncScrollLock();
        const target = el.querySelector('[data-shms-action="cancel"]') || focusables(el)[0] || el;
        target.focus?.();
        if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
        const onKey = (e) => trapFocus(e, el);
        el._shmsFocusTrap = onKey;
        el.addEventListener('keydown', onKey);
    };

    let globalConfirmCallback = null;
    let pendingConfirmForm = null;
    let pendingConfirmSubmitter = null;
    let pendingConfirmButton = null;

    window.closeShmsConfirm = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (el._shmsFocusTrap) { el.removeEventListener('keydown', el._shmsFocusTrap); el._shmsFocusTrap = null; }
        el.classList.add('hidden');
        el.setAttribute('aria-hidden', 'true');
        if (activeDialog === el) activeDialog = null;
        if (id === 'shmsGlobalConfirm') {
            globalConfirmCallback = null;
            pendingConfirmForm = null;
            pendingConfirmSubmitter = null;
            pendingConfirmButton = null;
        }
        syncScrollLock();
        if (dialogReturnFocus && document.contains(dialogReturnFocus)) {
            dialogReturnFocus.focus();
            dialogReturnFocus = null;
        }
    };

    window.shmsConfirmAction = function (options, onConfirm) {
        const opts = typeof options === 'string' ? { message: options } : (options || {});
        const titleEl = document.getElementById('shmsGlobalConfirm-title');
        const msgEl = document.getElementById('shmsGlobalConfirmMessage');
        const confirmBtn = document.querySelector('#shmsGlobalConfirm [data-shms-action="confirm"]');
        if (titleEl) titleEl.textContent = opts.title || @json(__('shms.confirm'));
        if (msgEl) msgEl.textContent = opts.message || '';
        if (confirmBtn) {
            const label = confirmBtn.querySelector('[data-shms-confirm-label]');
            if (label) label.textContent = opts.confirmLabel || @json(__('shms.confirm'));
            confirmBtn.className = 'px-4 py-2 rounded-lg ' + (opts.variant === 'danger' ? 'bg-[#DC2626] hover:bg-[#B91C1C]' : 'bg-[#0D9488] hover:bg-[#0F766E]') + ' text-white font-semibold shms-focus disabled:opacity-50 disabled:cursor-not-allowed min-w-[36px] min-h-[36px] inline-flex items-center gap-2';
        }
        globalConfirmCallback = typeof onConfirm === 'function' ? onConfirm : null;
        openShmsConfirm('shmsGlobalConfirm');
    };

    window.closeShmsToast = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden', 'opacity-0');
    };

    window.showShmsToast = function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        requestAnimationFrame(() => el.classList.remove('opacity-0'));
        setTimeout(() => el.classList.add('hidden', 'opacity-0'), 4000);
    };

    document.getElementById('shmsGlobalConfirm')?.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-shms-action]');
        if (!btn) return;
        if (btn.dataset.shmsAction === 'confirm') {
            const cb = globalConfirmCallback;
            const form = pendingConfirmForm;
            const submitter = pendingConfirmSubmitter;
            if (form) {
                form.dataset.shmsConfirmed = '1';
                const msg = document.getElementById('shmsGlobalConfirmMessage');
                const title = document.getElementById('shmsGlobalConfirm-title');
                if (title) title.textContent = @json(__('shms.confirm'));
                closeShmsConfirm('shmsGlobalConfirm');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
                } else {
                    form.submit();
                }
            } else if (pendingConfirmButton) {
                const b = pendingConfirmButton;
                pendingConfirmButton = null;
                b.dataset.shmsConfirmed = '1';
                closeShmsConfirm('shmsGlobalConfirm');
                b.click();
            } else {
                closeShmsConfirm('shmsGlobalConfirm');
                if (cb) cb();
            }
        }
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.shmsConfirmed === '1') {
            delete form.dataset.shmsConfirmed;
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        pendingConfirmForm = form;
        pendingConfirmSubmitter = e.submitter || null;
        const title = form.dataset.confirmTitle || @json(__('shms.confirm'));
        const message = form.dataset.confirm;
        const confirmLabel = form.dataset.confirmLabel || @json(__('shms.confirm'));
        const variant = form.dataset.confirmVariant || 'danger';
        let body = message;
        const vars = form.dataset.confirmVars || '';
        if (vars) {
            try {
                const replacements = JSON.parse(vars);
                Object.keys(replacements).forEach(key => { body = body.replaceAll(':' + key, replacements[key]); });
            } catch (err) { /* ignore malformed replacement JSON */ }
        }
        shmsConfirmAction({ title: title, message: body, confirmLabel: confirmLabel, variant: variant });
    }, true);

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('button[data-confirm]');
        if (!btn) return;
        if (btn.dataset.shmsConfirmed === '1') {
            delete btn.dataset.shmsConfirmed;
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        pendingConfirmButton = btn;
        const title = btn.dataset.confirmTitle || @json(__('shms.confirm'));
        const message = btn.dataset.confirm;
        const confirmLabel = btn.dataset.confirmLabel || @json(__('shms.confirm'));
        const variant = btn.dataset.confirmVariant || 'danger';
        shmsConfirmAction({ title: title, message: message, confirmLabel: confirmLabel, variant: variant });
    }, true);

    window.setShmsConfirmLoading = function (id, loading) {
        const el = document.getElementById(id);
        if (!el) return;
        const btn = el.querySelector('[data-shms-action="confirm"]');
        if (!btn) return;
        btn.disabled = !!loading;
        const label = btn.querySelector('[data-shms-confirm-label]');
        if (loading) {
            if (label) label.classList.add('hidden');
            if (!btn.querySelector('.shms-spinner')) {
                btn.insertAdjacentHTML('beforeend', '<svg class="shms-spinner animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>');
            }
        } else {
            if (label) label.classList.remove('hidden');
            btn.querySelector('.shms-spinner')?.remove();
        }
    };

    window.toggleShmsMobileDrawer = function (open) {
        const drawer = document.getElementById('mobile-menu-drawer');
        if (!drawer) return;
        const trigger = document.querySelector('[onclick="toggleShmsMobileDrawer(true)"]');
        if (open) {
            drawerReturnFocus = document.activeElement;
            drawer.classList.remove('hidden');
            drawer.setAttribute('aria-hidden', 'false');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            const panel = drawer.querySelector('aside');
            const onKey = (e) => trapFocus(e, panel);
            drawer._shmsFocusTrap = onKey;
            drawer.addEventListener('keydown', onKey);
            (focusables(drawer)[0] || panel).focus?.();
        } else {
            if (drawer._shmsFocusTrap) { drawer.removeEventListener('keydown', drawer._shmsFocusTrap); drawer._shmsFocusTrap = null; }
            drawer.classList.add('hidden');
            drawer.setAttribute('aria-hidden', 'true');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            if (drawerReturnFocus && document.contains(drawerReturnFocus)) drawerReturnFocus.focus();
        }
        syncScrollLock();
    };

    const NAV_STORAGE_KEY = 'shms_nav_expanded_domains_v1';

    function readExpandedNavDomains() {
        try {
            const raw = localStorage.getItem(NAV_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (err) {
            return [];
        }
    }

    function writeExpandedNavDomains(keys) {
        try {
            localStorage.setItem(NAV_STORAGE_KEY, JSON.stringify(Array.from(new Set(keys))));
        } catch (err) {
            // ignore storage quota / privacy mode errors
        }
    }

    function setNavDomainState(domainKey, expanded) {
        document.querySelectorAll('[data-nav-domain-key="' + domainKey + '"]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            const panelId = btn.getAttribute('aria-controls');
            const panel = panelId ? document.getElementById(panelId) : null;
            if (panel) panel.classList.toggle('hidden', !expanded);
            const chevron = btn.querySelector('[data-nav-chevron]');
            if (chevron) {
                chevron.classList.toggle('rotate-180', expanded);
                chevron.classList.toggle('text-teal-300', expanded);
            }
        });
    }

    window.toggleShmsNavDomain = function (btn) {
        if (!btn) return;
        const domainKey = btn.dataset.navDomainKey;
        if (!domainKey) return;
        const nextExpanded = btn.getAttribute('aria-expanded') !== 'true';
        setNavDomainState(domainKey, nextExpanded);

        const stored = readExpandedNavDomains().filter(function (k) { return k !== domainKey; });
        if (nextExpanded) stored.push(domainKey);
        writeExpandedNavDomains(stored);
    };

    // Restore user-expanded domains while always keeping the active domain expanded
    (function restoreNavDomains() {
        const stored = readExpandedNavDomains();
        stored.forEach(function (key) { setNavDomainState(key, true); });
        document.querySelectorAll('[data-nav-domain-wrapper][data-nav-domain-active="1"]').forEach(function (wrap) {
            const key = wrap.dataset.navDomainWrapper;
            if (key) setNavDomainState(key, true);
        });
    })();

    // Close mobile drawer automatically when a submenu link is clicked
    document.getElementById('mobile-menu-drawer')?.addEventListener('click', function (e) {
        if (e.target.closest('a[data-shms-nav-link]')) {
            toggleShmsMobileDrawer(false);
        }
    });

    window.toggleShmsNotifications = function () {
        const panel = document.getElementById('shmsNotificationsPanel');
        if (!panel) return;
        const willOpen = panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !willOpen);
        panel.closest('.relative')?.querySelector('button[aria-expanded]')?.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    };

    document.addEventListener('click', function (e) {
        const panel = document.getElementById('shmsNotificationsPanel');
        if (panel && !panel.classList.contains('hidden') && !e.target.closest('#shmsNotificationsPanel') && !e.target.closest('[aria-controls="shmsNotificationsPanel"]')) {
            panel.classList.add('hidden');
            document.querySelector('[aria-controls="shmsNotificationsPanel"]')?.setAttribute('aria-expanded', 'false');
        }
        const results = document.getElementById('globalSearchResults');
        if (results && !e.target.closest('#globalSearchForm') && !e.target.closest('#globalSearchResults')) {
            results.classList.add('hidden');
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (activeDialog) { closeShmsConfirm(activeDialog.id); return; }
            if (activeDrawer) { closeShmsDrawer(activeDrawer.id); return; }
            const mobile = document.getElementById('mobile-menu-drawer');
            if (mobile && !mobile.classList.contains('hidden')) { toggleShmsMobileDrawer(false); return; }
            document.getElementById('shmsNotificationsPanel')?.classList.add('hidden');
            document.querySelector('[aria-controls="shmsNotificationsPanel"]')?.setAttribute('aria-expanded', 'false');
            document.getElementById('globalSearchResults')?.classList.add('hidden');
        }
        if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && !e.ctrlKey && !e.metaKey) {
            const search = document.getElementById('globalClientSearch');
            if (search) { e.preventDefault(); search.focus(); search.select?.(); }
        }
    });

    // Global client search dropdown
    const searchInput = document.getElementById('globalClientSearch');
    const resultsBox = document.getElementById('globalSearchResults');
    let searchTimer = null;
    if (searchInput && resultsBox) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            if (q.length < 2) { resultsBox.classList.add('hidden'); resultsBox.innerHTML = ''; return; }
            searchTimer = setTimeout(() => {
                fetch('{{ route('clients.lookup') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                    .then(r => r.ok ? r.json() : [])
                    .then(items => {
                        resultsBox.replaceChildren();
                        if (!items.length) {
                            const emptyDiv = document.createElement('div');
                            emptyDiv.className = 'px-3 py-3 text-xs text-slate-500';
                            emptyDiv.textContent = @json(__('shms.no_data'));
                            resultsBox.appendChild(emptyDiv);
                        } else {
                            items.forEach(c => {
                                const link = document.createElement('a');
                                link.href = c.url || '#';
                                link.className = 'block px-3 py-2 hover:bg-slate-50 border-b border-slate-100 last:border-0';
                                const nameEl = document.createElement('div');
                                nameEl.className = 'text-xs font-semibold text-slate-800';
                                nameEl.textContent = c.name || '';
                                const metaEl = document.createElement('div');
                                metaEl.className = 'text-[11px] text-slate-500 flex gap-2';
                                const codeEl = document.createElement('span');
                                codeEl.className = 'font-mono';
                                codeEl.textContent = c.code || '';
                                metaEl.appendChild(codeEl);
                                if (c.phone) {
                                    const phoneEl = document.createElement('span');
                                    phoneEl.textContent = c.phone;
                                    metaEl.appendChild(phoneEl);
                                }
                                link.appendChild(nameEl);
                                link.appendChild(metaEl);
                                resultsBox.appendChild(link);
                            });
                        }
                        resultsBox.classList.remove('hidden');
                    })
                    .catch(() => { resultsBox.classList.add('hidden'); });
            }, 220);
        });
    }

    // Top loading bar for navigation/forms
    const progress = document.getElementById('shmsTopProgress');
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.action && form.action.includes('/logout')) {
            try {
                sessionStorage.clear();
                Object.keys(localStorage).forEach(k => {
                    if (k.startsWith('therapy-draft-') || k.startsWith('shms_adm_draft') || k.startsWith('shms.')) {
                        localStorage.removeItem(k);
                    }
                });
            } catch (err) {}
        }
        if (form.dataset.shmsNoLoading !== undefined) return;
        if (progress) { progress.classList.add('active'); }
        const submitter = e.submitter;
        if (submitter && submitter.tagName === 'BUTTON' && !submitter.dataset.shmsKeepEnabled) {
            setTimeout(() => { submitter.disabled = true; submitter.classList.add('opacity-60'); }, 10);
        }
    });
    window.addEventListener('pageshow', function () {
        if (progress) progress.classList.remove('active');
        document.querySelectorAll('button[disabled]').forEach(btn => {
            if (btn.dataset.shmsAction === 'confirm') return;
            btn.disabled = false;
            btn.classList.remove('opacity-60');
        });
    });
})();
</script>

@stack('scripts')
<script src="{{ asset('js/shms-offline-sync.js') }}" defer></script>
</body>
</html>
