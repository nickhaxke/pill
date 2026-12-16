<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403, 'Account inactive or unauthenticated.');

        if (! empty($roles) && ! in_array($user->roleEnum()->value, $roles, true)) {
            abort(403, 'You do not have permission for this module.');
        }

        return $next($request);
    }
}
