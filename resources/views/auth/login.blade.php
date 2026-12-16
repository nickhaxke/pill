<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('shms.sign_in') }} — {{ __('shms.app_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-[#0F172A] font-sans antialiased flex items-center justify-center p-4">
@php
    $locale = app()->getLocale();
    $groupedDemos = $demoUsers->groupBy(fn ($u) => $u->roleEnum()->tierGroup());
@endphp

<div class="w-full max-w-3xl bg-white rounded-2xl shadow-2xl border border-slate-200/80 overflow-hidden grid md:grid-cols-12">
    {{-- Left: Clean Sign-In Form --}}
    <div class="md:col-span-6 p-6 sm:p-8 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-6">
                @if($demoUsers->isNotEmpty())
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100 text-amber-700 text-[10px] font-semibold border border-amber-200 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                        {{ __('shms.demo_mode') }}
                    </span>
                @endif
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#0D9488] text-white font-extrabold flex items-center justify-center text-base">+</div>
                    <div>
                        <div class="text-sm font-extrabold text-slate-900 leading-none">{{ __('shms.app_name') }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.app_subtitle') }}</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('context.locale') }}" class="inline-flex rounded-md bg-slate-100 p-0.5 border border-slate-200">
                    @csrf
                    <button type="submit" name="locale" value="en" class="px-2 py-0.5 text-[11px] font-bold rounded cursor-pointer {{ $locale === 'en' ? 'bg-[#0F172A] text-white' : 'text-slate-600' }}">EN</button>
                    <button type="submit" name="locale" value="sw" class="px-2 py-0.5 text-[11px] font-bold rounded cursor-pointer {{ $locale === 'sw' ? 'bg-[#0F172A] text-white' : 'text-slate-600' }}">SW</button>
                </form>
            </div>

            <h1 class="text-lg font-bold text-slate-900 mb-4">{{ __('shms.sign_in_heading') }}</h1>

            @if($errors->any())
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 text-xs font-medium px-3 py-2 rounded-lg">
                    {{ $errors->first() }}
                </div>
            @endif

            <form id="shmsLoginForm" method="POST" action="{{ route('login.attempt') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('shms.email_or_phone') }}</label>
                    <input type="email" name="email" value="{{ old('email', 'director@shms.local') }}" required autofocus
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('shms.password') }}</label>
                    <input type="password" name="password" value="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#0D9488]">
                    <span>{{ __('shms.remember_me') }}</span>
                </label>
                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold text-sm transition cursor-pointer">
                    {{ __('shms.sign_in') }}
                </button>
            </form>
        </div>

        <div class="mt-6 pt-3 border-t border-slate-100 text-[11px] text-slate-400">
            {{ __('shms.confidential_notice') }}
        </div>
    </div>

    {{-- Right: 3-Tier Quick Role Switcher (Local Dev) --}}
    @if($demoUsers->isNotEmpty())
        <div class="md:col-span-6 bg-slate-50 border-t md:border-t-0 md:border-l border-slate-200 p-6 flex flex-col">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-700">{{ __('shms.demo_accounts') }}</span>
                <span class="text-[10px] font-mono text-slate-400">1-Click Sign In</span>
            </div>

            <div class="flex gap-1 mb-3 bg-slate-200/70 p-0.5 rounded-lg text-[11px] font-semibold">
                <button type="button" onclick="switchRoleTab('hq')" id="tab-btn-hq" class="flex-1 py-1 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer">{{ __('shms.tier_hq') }}</button>
                <button type="button" onclick="switchRoleTab('clinical')" id="tab-btn-clinical" class="flex-1 py-1 rounded-md text-slate-600 cursor-pointer">{{ __('shms.tier_clinical') }}</button>
                <button type="button" onclick="switchRoleTab('ops')" id="tab-btn-ops" class="flex-1 py-1 rounded-md text-slate-600 cursor-pointer">{{ __('shms.tier_ops') }}</button>
            </div>

            @foreach(['hq', 'clinical', 'ops'] as $tier)
                <div id="role-panel-{{ $tier }}" class="{{ $tier === 'hq' ? '' : 'hidden' }} space-y-1.5 overflow-y-auto max-h-72 pr-0.5">
                    @foreach($groupedDemos->get($tier, collect()) as $d)
                        <button type="button"
                                onclick="quickSignIn('{{ $d->email }}')"
                                class="w-full text-left px-3 py-2 rounded-lg bg-white border border-slate-200 hover:border-[#0D9488] hover:bg-teal-50/40 transition flex items-center justify-between gap-2 cursor-pointer">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-slate-800 truncate">{{ $d->roleLabel($locale) }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $d->name }}</div>
                            </div>
                            <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 shrink-0">
                                {{ $d->isGlobalRole() ? 'Global' : $d->centres->pluck('code')->implode(', ') }}
                            </span>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
    function quickSignIn(email) {
        const form = document.getElementById('shmsLoginForm');
        form.querySelector('input[name=email]').value = email;
        form.querySelector('input[name=password]').value = 'password';
        form.submit();
    }

    function switchRoleTab(tier) {
        ['hq', 'clinical', 'ops'].forEach(t => {
            document.getElementById('role-panel-' + t)?.classList.toggle('hidden', t !== tier);
            const btn = document.getElementById('tab-btn-' + t);
            if (btn) {
                btn.className = t === tier
                    ? 'flex-1 py-1 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer'
                    : 'flex-1 py-1 rounded-md text-slate-600 cursor-pointer';
            }
        });
    }
</script>
</body>
</html>
