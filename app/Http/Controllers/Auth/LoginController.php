<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        $demoEnabled = app()->environment('local') && (bool) config('shms.demo_login_enabled', false);
        $demoUsers = $demoEnabled
            ? User::query()->with('centres')->where('is_active', true)->orderBy('id')->get()
            : collect();

        return view('auth.login', compact('demoUsers', 'demoEnabled'));
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])]);
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        $locale = in_array($user->preferred_lang, ['en', 'sw'], true) ? $user->preferred_lang : 'en';
        $accessibleIds = $user->accessibleCentreIds();
        $initialCentre = ($user->isGlobalRole() || count($accessibleIds) > 1)
            ? 'all'
            : ($accessibleIds[0] ?? null);

        session([
            'locale' => $locale,
            'active_centre_id' => $initialCentre,
        ]);

        AuditLogger::record('user.login', $user, is_numeric($initialCentre) ? (int) $initialCentre : null);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AuditLogger::record('user.logout', Auth::user());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
