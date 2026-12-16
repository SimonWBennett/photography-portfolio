<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorAuthentication
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($request->routeIs('login.store')) {
            $request->merge(['remember' => false]);
        }

        if (! $user || ! $request->routeIs('admin.*', 'two-factor.*')) {
            return $next($request);
        }

        abort_if($request->routeIs('two-factor.disable'), 403);

        $isEnrolment = $request->routeIs(
            'two-factor.enable', 'two-factor.confirm', 'two-factor.qr-code', 'two-factor.secret-key'
        );

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            if ($isEnrolment || $request->routeIs('two-factor.setup')) {
                return $next($request);
            }

            abort_if($request->expectsJson(), 403, 'Two-factor setup required.');

            return to_route('two-factor.setup');
        }

        if ($user->cannot('verified-session')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_if($request->expectsJson(), 401);

            return to_route('login');
        }

        abort_if($isEnrolment, 403);

        return $next($request);
    }
}
