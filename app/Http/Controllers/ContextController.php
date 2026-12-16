<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContextController extends Controller
{
    public function switchLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:en,sw'],
        ]);

        session(['locale' => $validated['locale']]);

        if (Auth::check()) {
            Auth::user()->forceFill(['preferred_lang' => $validated['locale']])->save();
        }

        return back();
    }

    public function switchCentre(Request $request): RedirectResponse
    {
        $user = $request->user();
        $target = (string) $request->input('centre_id', '');
        $accessibleIds = $user->accessibleCentreIds();

        if ($target === 'all') {
            abort_unless($user->isGlobalRole() || count($accessibleIds) > 1, 403, 'Multi-centre view not permitted.');
            session(['active_centre_id' => 'all']);

            return back();
        }

        $centreId = (int) $target;
        abort_unless(in_array($centreId, $accessibleIds, true), 403, 'Unauthorized centre selection.');
        session(['active_centre_id' => $centreId]);

        return back();
    }
}
