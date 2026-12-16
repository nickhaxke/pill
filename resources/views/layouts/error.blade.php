<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $errorTitle ?? __('shms.error') }} — {{ __('shms.app_name') }}</title>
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
    <a href="{{ route('dashboard') }}" class="shms-focus fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 bg-[#0D9488] text-white px-4 py-2 rounded-md font-semibold text-sm hidden sm:block">
        {{ __('shms.back_to_dashboard') }}
    </a>

    <div class="w-full max-w-md text-center">
        <div class="w-10 h-10 rounded-xl bg-[#0F172A] text-white font-extrabold flex items-center justify-center mx-auto mb-4 text-sm">+</div>

        <h1 class="text-[24px] font-extrabold text-navy-900 mb-1">{{ $statusCode }}</h1>
        <p class="text-[14px] text-slate-600 mb-6">{{ $errorTitle }}</p>

        <p class="text-[13px] text-slate-500 mb-8 max-w-sm mx-auto leading-relaxed">
            {{ $errorMessage }}
        </p>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center w-full sm:w-auto bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold rounded-md px-4 py-2.5 text-sm shms-focus transition min-w-[36px] min-h-[36px]">
                {{ __('shms.back_to_dashboard') }}
            </a>
            @if($showSupport ?? false)
                <button type="button" class="inline-flex items-center justify-center w-full sm:w-auto bg-white border border-slate-200 text-slate-900 hover:bg-slate-50 font-semibold rounded-md px-4 py-2.5 text-sm shms-focus transition min-w-[36px] min-h-[36px]">
                    {{ __('shms.contact_support') }}
                </button>
            @endif>
        </div>

        @if($envHint ?? false)
            <p class="mt-6 text-[11px] font-mono text-slate-400">{{ $envHint }}</p>
        @endif>
    </div>
</body>
</html>
