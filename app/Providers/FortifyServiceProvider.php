<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Users\AccountSuspensionAction;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(AccountSuspensionAction $suspension): void
    {
        Event::listen([Failed::class, TwoFactorAuthenticationFailed::class], function (Failed|TwoFactorAuthenticationFailed $event) use ($suspension): void {
            if (request()->routeIs('login.store', 'two-factor.login.store') && $event->user instanceof User) {
                $suspension->recordFailure($event->user);
            }
        });

        Event::listen(TwoFactorAuthenticationChallenged::class, function (TwoFactorAuthenticationChallenged $event): void {
            if ($event->user->suspended) {
                session()->forget('login');
                throw ValidationException::withMessages([Fortify::username() => __('auth.failed')]);
            }
            session()->put('login.session_version', $event->user->session_version);
        });

        Event::listen(Login::class, function (Login $event) use ($suspension): void {
            if ($event->user instanceof User) {
                if (! $suspension->completeLogin($event->user)) {
                    session()->invalidate();
                    session()->regenerateToken();
                    throw ValidationException::withMessages([Fortify::username() => __('auth.failed')]);
                }
                session()->put('auth.session_version', $event->user->session_version);
                session()->forget('login');
            }

            if (! $event->remember && request()->routeIs('login.store', 'two-factor.login.store')) {
                session()->passwordConfirmed();
                if ($event->user instanceof User && $event->user->cannot('access-admin')) {
                    session()->put('url.intended', route($event->user->hasEnabledTwoFactorAuthentication() ? 'home' : 'two-factor.setup'));
                }
            }
        });

        Event::listen([
            TwoFactorAuthenticationConfirmed::class,
            ValidTwoFactorAuthenticationCodeProvided::class,
        ], function (TwoFactorAuthenticationConfirmed|ValidTwoFactorAuthenticationCodeProvided $event): void {
            session()->put('auth.two_factor_user', $event->user->getKey());
        });

        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

    }
}
