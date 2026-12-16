<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireTwoFactorAuthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',

        then: function () {
            Route::middleware(['web', 'auth', RequireTwoFactorAuthentication::class])
                ->prefix('admin')->name('admin.')->group(base_path('routes/settings.php'));
            Route::middleware(['web', 'auth', RequireTwoFactorAuthentication::class, 'can:access-admin', AdminMiddleware::class])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToPriorityList(StartSession::class, EnsureActiveAccount::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireTwoFactorAuthentication::class);
        $middleware->redirectUsersTo(fn (Request $request): string => route($request->user()?->can('access-admin') ? 'admin.home' : 'home'));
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
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
