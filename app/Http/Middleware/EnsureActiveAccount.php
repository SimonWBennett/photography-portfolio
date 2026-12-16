<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    /** @param Closure(Request):Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $session = $request->session();

        if ($user && ($user->suspended || $user->session_version !== $session->get('auth.session_version', 0))) {
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();
            $session->flash('status', __('Your session has ended. Please sign in again.'));
        }

        if ($request->routeIs('two-factor.login', 'two-factor.login.store') && $session->has('login.id')) {
            $challenged = User::find($session->get('login.id'));
            if (! $challenged instanceof User || $challenged->suspended || $challenged->session_version !== $session->get('login.session_version', 0)) {
                $session->forget('login');
                abort_if($request->expectsJson(), 401);

                return to_route('login');
            }
        }

        return $next($request);
    }
}
