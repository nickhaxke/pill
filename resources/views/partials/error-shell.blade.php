@php
    $statusCode = $statusCode ?? 500;
    $errorTitle = $errorTitle ?? __('shms.error');
    $errorMessage = $errorMessage ?? __('shms.error_500_message');
    $showSupport = $showSupport ?? false;
    $isLocal = app()->environment('local');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $errorTitle }} — {{ __('shms.app_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body { background-color: #F8FAFC; color: #0F172A; font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        .shms-focus:focus-visible { outline: none; box-shadow: 0 0 0 2px #0D9488, 0 0 0 4px #FFFFFF; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">
    <main class="w-full max-w-md">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl p-6 sm:p-8 text-center">
            <div class="flex items-center justify-center gap-2.5 mb-6">
                <div class="w-9 h-9 rounded-lg bg-[#0F172A] text-white font-extrabold flex items-center justify-center text-sm" aria-hidden="true">+</div>
                <div class="text-left">
                    <div class="text-sm font-extrabold text-slate-900 leading-none">{{ __('shms.app_name') }}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.app_subtitle') }}</div>
                </div>
            </div>

            <div class="inline-flex items-center justify-center rounded-full bg-slate-100 text-slate-700 font-mono text-[11px] font-bold px-3 py-1 mb-3">
                HTTP {{ $statusCode }}
            </div>
            <h1 class="text-[22px] font-extrabold text-slate-900 mb-2">{{ $errorTitle }}</h1>
            <p class="text-[13px] text-slate-500 mb-7 leading-relaxed">{{ $errorMessage }}</p>

            <div class="flex flex-col sm:flex-row gap-2.5 justify-center">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center w-full sm:w-auto bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold rounded-lg px-4 py-2.5 text-sm shms-focus transition min-w-[36px] min-h-[36px]">
                        {{ __('shms.back_to_dashboard') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center w-full sm:w-auto bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold rounded-lg px-4 py-2.5 text-sm shms-focus transition min-w-[36px] min-h-[36px]">
                        {{ __('shms.sign_in') }}
                    </a>
                @endauth
                @if($showSupport)
                    <a href="mailto:support@shms.local" class="inline-flex items-center justify-center w-full sm:w-auto bg-white border border-slate-200 text-slate-900 hover:bg-slate-50 font-semibold rounded-lg px-4 py-2.5 text-sm shms-focus transition min-w-[36px] min-h-[36px]">
                        {{ __('shms.contact_support') }}
                    </a>
                @endif
            </div>

            @if($statusCode === 419)
                <p class="mt-4 text-[12px] text-slate-500">{{ __('shms.error_419_help') }}</p>
            @endif

            @if($isLocal)
                <p class="mt-6 text-[11px] font-mono text-amber-600">{{ __('shms.demo_mode') }}</p>
            @endif
        </div>
    </main>
</body>
</html>
