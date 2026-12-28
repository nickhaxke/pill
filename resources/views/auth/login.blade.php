<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F172A">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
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
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-900">
@php
    $locale = app()->getLocale();
    $brandSummary = app(\App\Services\CompanyProfileService::class)->brandSummary();
    $tierByRole = [
        'top_director' => 'hq', 'manager' => 'hq', 'program_manager' => 'hq', 'assistant_manager' => 'hq', 'accountant' => 'hq',
        'head_supervisor' => 'centre', 'assistant_supervisor' => 'centre', 'cook' => 'centre',
        'doctor' => 'clinical', 'nurse' => 'clinical', 'psychologist' => 'clinical', 'counsellor' => 'clinical',
    ];
    $groupedDemos = $demoUsers->groupBy(fn ($u) => $tierByRole[$u->role_key instanceof \BackedEnum ? (string) $u->role_key->value : (string) $u->role_key] ?? 'centre');
    $showDemos = $demoEnabled && $demoUsers->isNotEmpty();
@endphp

<header class="fixed top-0 inset-x-0 z-20 flex items-center justify-between gap-3 px-4 sm:px-6 py-3">
    <div class="flex items-center gap-2.5">
        @if(!empty($brandSummary['logo_url']))
            <img src="{{ $brandSummary['logo_url'] }}" alt="{{ $brandSummary['name'] }}" class="w-9 h-9 rounded-lg bg-white border border-slate-200 p-0.5 object-contain shadow-xs">
        @else
            <div class="w-9 h-9 rounded-lg bg-[#0D9488] text-white font-extrabold flex items-center justify-center text-base" aria-hidden="true">+</div>
        @endif
        <div>
            <div class="text-sm font-extrabold text-slate-900 leading-none">{{ __('shms.app_name') }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.app_subtitle') }}</div>
        </div>
    </div>
    <form method="POST" action="{{ route('context.locale') }}" class="inline-flex rounded-md bg-white p-0.5 border border-slate-200 shadow-sm">
        @csrf
        <button type="submit" name="locale" value="en" class="px-2.5 py-1 text-[11px] font-bold rounded cursor-pointer {{ $locale === 'en' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">{{ __('shms.lang_en_code') }}</button>
        <button type="submit" name="locale" value="sw" class="px-2.5 py-1 text-[11px] font-bold rounded cursor-pointer {{ $locale === 'sw' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">{{ __('shms.lang_sw_code') }}</button>
    </form>
</header>

<main class="min-h-screen grid lg:grid-cols-12">
    {{-- Brand / trust panel --}}
    <section class="hidden lg:flex lg:col-span-5 xl:col-span-6 bg-[#0F172A] text-white flex-col justify-between p-10 xl:p-14 relative overflow-hidden">
        <div class="absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 22px 22px;" aria-hidden="true"></div>
        <div class="relative">
            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/10 text-[11px] font-semibold text-teal-300 border border-white/10">{{ __('shms.app_subtitle') }}</span>
            <h1 class="mt-6 text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight">{{ __('shms.login_hero_title') }}</h1>
            <p class="mt-3 text-sm text-slate-300 max-w-md leading-relaxed">{{ __('shms.login_hero_body') }}</p>
            <ul class="mt-8 space-y-3 text-sm text-slate-200">
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-md bg-teal-500/20 text-teal-300 flex items-center justify-center"><svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>{{ __('shms.login_feature_clinical') }}</li>
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-md bg-teal-500/20 text-teal-300 flex items-center justify-center"><svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>{{ __('shms.login_feature_ops') }}</li>
                <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-md bg-teal-500/20 text-teal-300 flex items-center justify-center"><svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>{{ __('shms.login_feature_audit') }}</li>
            </ul>
        </div>
        <p class="relative text-[11px] text-slate-400">{{ __('shms.confidential_notice') }}</p>
    </section>

    {{-- Sign-in form --}}
    <section class="lg:col-span-7 xl:col-span-6 flex items-center justify-center px-4 py-24 sm:px-8">
        <div class="w-full max-w-md">
            @if($showDemos)
                <div class="mb-4 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 text-[11px] font-semibold border border-amber-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                    {{ __('shms.demo_mode') }}
                </div>
            @endif
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 p-6 sm:p-8">
                <div class="mb-6">
                    <h2 class="text-xl font-extrabold text-slate-900">{{ __('shms.sign_in_heading') }}</h2>
                    <p class="text-xs text-slate-500 mt-1">{{ __('shms.login_subtitle') }}</p>
                </div>

                @if($errors->any())
                    <div role="alert" class="mb-4 bg-red-50 border border-red-200 text-red-700 text-xs font-medium px-3 py-2.5 rounded-lg flex items-start gap-2">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form id="shmsLoginForm" method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="loginEmail" class="block text-xs font-semibold text-slate-700 mb-1">{{ __('shms.email_or_phone') }}</label>
                        <input id="loginEmail" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="loginPassword" class="block text-xs font-semibold text-slate-700">{{ __('shms.password') }}</label>
                            <button type="button" onclick="toggleLoginPassword()" id="togglePasswordBtn" class="text-[11px] font-semibold text-[#0F766E] hover:underline cursor-pointer" aria-pressed="false">{{ __('shms.show_password') }}</button>
                        </div>
                        <input id="loginPassword" type="password" name="password" required autocomplete="current-password"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#0D9488]">
                            <span>{{ __('shms.remember_me') }}</span>
                        </label>
                        <button type="button" onclick="openShmsForgotHelp()" class="text-[11px] font-semibold text-[#0F766E] hover:underline cursor-pointer">{{ __('shms.forgot_password') }}</button>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold text-sm transition cursor-pointer min-h-[40px]">
                        {{ __('shms.sign_in') }}
                    </button>
                </form>

                <div class="mt-4 pt-4 border-t border-slate-100 text-[11px] text-slate-500 flex flex-wrap items-center justify-between gap-2">
                    <span>{{ __('shms.confidential_notice') }}</span>
                    <a href="mailto:support@shms.local" class="font-semibold text-[#0F766E] hover:underline">{{ __('shms.contact_admin') }}</a>
                </div>
            </div>

            @if($showDemos)
                <div class="mt-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-slate-700">{{ __('shms.demo_accounts') }}</span>
                        <span class="text-[10px] font-mono text-slate-400">{{ __('shms.local_only') }}</span>
                    </div>
                    <div class="flex gap-1 mb-3 bg-slate-100 p-0.5 rounded-lg text-[11px] font-semibold">
                        <button type="button" onclick="switchRoleTab('hq')" id="tab-btn-hq" class="flex-1 py-1.5 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer">{{ __('shms.tier_hq') }}</button>
                        <button type="button" onclick="switchRoleTab('clinical')" id="tab-btn-clinical" class="flex-1 py-1.5 rounded-md text-slate-600 cursor-pointer">{{ __('shms.tier_clinical') }}</button>
                        <button type="button" onclick="switchRoleTab('ops')" id="tab-btn-ops" class="flex-1 py-1.5 rounded-md text-slate-600 cursor-pointer">{{ __('shms.tier_ops') }}</button>
                    </div>
                    @foreach(['hq', 'clinical', 'ops'] as $tier)
                        <div id="role-panel-{{ $tier }}" class="{{ $tier === 'hq' ? '' : 'hidden' }} space-y-1.5 overflow-y-auto max-h-64 pr-0.5">
                            @foreach($groupedDemos->get($tier, collect()) as $d)
                                <button type="button" onclick="quickSignIn('{{ $d->email }}')"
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
    </section>
</main>

{{-- Forgot password / contact admin helper --}}
<div id="forgotHelpModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="forgotHelpTitle">
    <button type="button" onclick="closeShmsForgotHelp()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm cursor-default" aria-label="{{ __('shms.close') }}"></button>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="pointer-events-auto w-full max-w-sm bg-white rounded-xl border border-slate-200 shadow-2xl p-5 text-sm">
            <h3 id="forgotHelpTitle" class="font-bold text-slate-900 mb-2">{{ __('shms.forgot_password') }}</h3>
            <p class="text-xs text-slate-600 leading-relaxed">{{ __('shms.forgot_password_help') }}</p>
            <div class="mt-4 flex justify-end gap-2">
                <a href="mailto:support@shms.local" class="px-3 py-2 rounded-lg bg-[#0D9488] text-white text-xs font-semibold">{{ __('shms.contact_admin') }}</a>
                <button type="button" onclick="closeShmsForgotHelp()" class="px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">{{ __('shms.close') }}</button>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleLoginPassword() {
        const input = document.getElementById('loginPassword');
        const btn = document.getElementById('togglePasswordBtn');
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? @json(__('shms.hide_password')) : @json(__('shms.show_password'));
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    }

    function openShmsForgotHelp() {
        document.getElementById('forgotHelpModal')?.classList.remove('hidden');
    }

    function closeShmsForgotHelp() {
        document.getElementById('forgotHelpModal')?.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeShmsForgotHelp();
    });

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
                    ? 'flex-1 py-1.5 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer'
                    : 'flex-1 py-1.5 rounded-md text-slate-600 cursor-pointer';
            }
        });
    }
</script>
</body>
</html>
