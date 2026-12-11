<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage in routes: RoleMiddleware::class . ':admin'  or  ':customer,provider'
 * Also signs out accounts that an admin has suspended.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your account has been suspended. Please contact customer service to find out why.'])
                ->with('suspended', true);
        }

        abort_unless($user && in_array($user->role, $roles, true), 403, 'You do not have access to this page.');

        return $next($request);
    }
}
