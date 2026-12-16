<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale');

        if (! in_array($locale, ['en', 'sw'], true) && Auth::check()) {
            $userLocale = Auth::user()->preferred_lang;
            if (in_array($userLocale, ['en', 'sw'], true)) {
                $locale = $userLocale;
                session(['locale' => $locale]);
            }
        }

        $defaultLocale = in_array(config('app.locale'), ['en', 'sw'], true) ? config('app.locale') : 'en';
        App::setLocale(in_array($locale, ['en', 'sw'], true) ? $locale : $defaultLocale);

        return $next($request);
    }
}
