<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class SecureFortifyOperations
{
    /** @param Closure(Request):Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('password.email', 'password.update', 'two-factor.confirm')) {
            return app(ThrottleRequests::class)->handle($request, fn (Request $request): Response => $this->protect($request, $next), 'account-security');
        }

        return $this->protect($request, $next);
    }

    /** @param Closure(Request):Response $next */
    private function protect(Request $request, Closure $next): Response
    {
        $challenge = $request->routeIs('two-factor.login.store');
        $factor = $request->routeIs('two-factor.*') && ! $request->routeIs('two-factor.login', 'two-factor.login.store');
        if ($factor && $request->user() && ! $request->user()->hasVerifiedEmail()) {
            return app(EnsureEmailIsVerified::class)->handle($request, $next);
        }
        if (! $challenge && ! $request->routeIs('verification.verify', 'two-factor.enable', 'two-factor.confirm', 'two-factor.regenerate-recovery-codes')) {
            return $next($request);
        }
        $id = $challenge ? $request->session()->get('login.id') : $request->user()?->id;
        if (! $id) {
            return $next($request);
        }

        // Fortify loads and mutates the challenged user inside its controller.
        try {
            return DB::transaction(function () use ($request, $next, $challenge, $id): Response {
                $locked = User::query()->whereKey($id)->lockForUpdate()->first();
                $version = $request->session()->get($challenge ? 'login.session_version' : 'auth.session_version', 0);
                abort_if(! $locked || $locked->suspended || $locked->session_version !== $version, 401);
                if (! $challenge) {
                    $request->user()->setRawAttributes($locked->getAttributes(), true);
                }
                $response = $next($request);
                // Laravel's routing pipeline may already have rendered a persistence failure.
                if ($response->isServerError()) {
                    throw $response->exception ?? new \RuntimeException('Account security operation failed.');
                }

                return $response;
            });
        } catch (\Throwable $exception) {
            // Session data does not roll back with the database transaction.
            $request->session()->invalidate();
            throw $exception;
        }
    }
}
