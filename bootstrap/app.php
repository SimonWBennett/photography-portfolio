<?php

use App\Actions\Users\RecordAuthenticationAction;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\BrowserSecurity;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireTwoFactorAuthentication;
use App\Http\Middleware\SecureFortifyOperations;
use App\Models\User;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',

        then: function () {
            Route::middleware(['web', 'auth', 'verified', RequireTwoFactorAuthentication::class])
                ->prefix('admin')->name('admin.')->group(base_path('routes/settings.php'));
            Route::middleware(['web', 'auth', 'verified', RequireTwoFactorAuthentication::class, 'can:access-admin', AdminMiddleware::class])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_FOR);
        $middleware->prepend([TrustProxies::class, BrowserSecurity::class]);

        $middleware->appendToPriorityList(StartSession::class, EnsureActiveAccount::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireTwoFactorAuthentication::class);
        $middleware->prependToPriorityList(RequireTwoFactorAuthentication::class, EnsureEmailIsVerified::class);
        $middleware->prependToPriorityList(RequireTwoFactorAuthentication::class, SecureFortifyOperations::class);
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();
            if (! $user?->hasVerifiedEmail()) {
                return route('verification.notice');
            }
            if (! $user->hasEnabledTwoFactorAuthentication()) {
                return route('two-factor.setup');
            }

            return route($user->can('access-admin') ? 'admin.home' : 'home');
        });
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->trimStrings(except: ['body']);

        $middleware->web(append: [
            EnsureActiveAccount::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token']);

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() === 403 && $request->routeIs('admin.*') && $request->user() instanceof User) {
                $actor = $request->user();
                $target = $request->route('user');
                $event = 'denied.'.$request->route()->getName();
                RateLimiter::attempt($event.':'.$actor->id, 10, function () use ($event, $actor, $target): void {
                    app(RecordAuthenticationAction::class)->handle($event, $target instanceof User ? $target : null, $actor, failed: true);
                });
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
