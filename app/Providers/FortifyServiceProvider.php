<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Users\AccountSuspensionAction;
use App\Actions\Users\RecordAuthenticationAction;
use App\Http\Responses\VerifiedEmailResponse;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Verified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(VerifyEmailResponse::class, VerifiedEmailResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, fn () => new SuccessfulPasswordResetLinkRequestResponse('passwords.sent'));
        $this->app->bind(FailedPasswordResetResponse::class, fn () => new \Laravel\Fortify\Http\Responses\FailedPasswordResetResponse('passwords.token'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(AccountSuspensionAction $suspension, RecordAuthenticationAction $audit): void
    {
        Event::listen([Failed::class, TwoFactorAuthenticationFailed::class], function (Failed|TwoFactorAuthenticationFailed $event) use ($suspension, $audit): void {
            if (! request()->routeIs('login.store', 'two-factor.login.store')) {
                return;
            }
            DB::transaction(function () use ($audit, $event, $suspension): void {
                $user = $event->user instanceof User ? $event->user : null;
                $audit->handle($event instanceof Failed ? 'password-failed' : 'two-factor-failed', $user, failed: true);
                if ($user) {
                    $suspension->recordFailure($user);
                }
            }, 3);
        });

        Event::listen(Logout::class, function (Logout $event) use ($audit): void {
            if ($event->user instanceof User) {
                $audit->handle('logout', $event->user, $event->user);
            }
        });

        Event::listen([
            Verified::class,
            RecoveryCodesGenerated::class,
            TwoFactorAuthenticationConfirmed::class,
        ], function (Verified|RecoveryCodesGenerated|TwoFactorAuthenticationConfirmed $event) use ($audit): void {
            if (! $event->user instanceof User) {
                return;
            }
            $audit->handle(match (true) {
                $event instanceof Verified => 'email-verified',
                $event instanceof RecoveryCodesGenerated => 'recovery-codes-regenerated',
                default => 'two-factor-enrolled',
            }, $event->user, $event->user);
        });

        Event::listen(TwoFactorAuthenticationChallenged::class, function (TwoFactorAuthenticationChallenged $event): void {
            if ($event->user->suspended) {
                session()->forget('login');
                throw ValidationException::withMessages([Fortify::username() => __('auth.failed')]);
            }
            session()->put([
                'login.session_version' => $event->user->session_version,
                'login.password_at' => now()->timestamp,
            ]);
        });

        Event::listen(Login::class, function (Login $event) use ($suspension): void {
            if ($event->user instanceof User) {
                try {
                    if (! $suspension->completeLogin($event->user, request()->routeIs('two-factor.login.store'))) {
                        throw ValidationException::withMessages([Fortify::username() => __('auth.failed')]);
                    }
                } catch (\Throwable $exception) {
                    // SessionGuard writes its login key before dispatching Login.
                    session()->invalidate();
                    throw $exception;
                }
                session()->put('auth.session_version', $event->user->session_version);
            }

            if (! $event->remember && request()->routeIs('login.store', 'two-factor.login.store')) {
                $passwordAt = request()->routeIs('two-factor.login.store')
                    ? session('login.password_at', 0)
                    : now()->timestamp;
                session()->put('auth.password_confirmed_at', $passwordAt);
                if ($event->user instanceof User && ! $event->user->hasVerifiedEmail()) {
                    $intended = session('url.intended', '');
                    if (! str_starts_with($intended, route('verification.notice').'/')) {
                        session()->put('url.intended', route('verification.notice'));
                    }
                } elseif ($event->user instanceof User && $event->user->cannot('access-admin')) {
                    session()->put('url.intended', route($event->user->hasEnabledTwoFactorAuthentication() ? 'home' : 'two-factor.setup'));
                }
            }
            session()->forget('login');
        });

        Event::listen([
            TwoFactorAuthenticationConfirmed::class,
            ValidTwoFactorAuthenticationCodeProvided::class,
        ], function (TwoFactorAuthenticationConfirmed|ValidTwoFactorAuthenticationCodeProvided $event): void {
            if ($event instanceof TwoFactorAuthenticationConfirmed) {
                session()->regenerate(true);
            }
            session()->put('auth.two_factor_user', $event->user->getKey());
        });

        Fortify::confirmPasswordsUsing(function (User $user, #[\SensitiveParameter] ?string $password) use ($audit): bool {
            $confirmed = Hash::check($password ?? '', $user->password);
            $audit->handle('password-confirmation', $user, $user, failed: ! $confirmed);
            if ($confirmed) {
                session()->regenerate(true);
            }

            return $confirmed;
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
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(6)->by($request->route()?->getName().'|'.$request->user()?->id));
        RateLimiter::for('account-security', fn (Request $request) => Limit::perMinute(6)->by($request->route()?->getName().'|'.($request->user()->id ?? $request->ip())));

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower((string) $request->string(Fortify::username())).'|'.$request->ip());

            return [Limit::perMinute(5)->by($throttleKey), Limit::perMinute(30)->by('ip:'.$request->ip())];
        });

    }
}
