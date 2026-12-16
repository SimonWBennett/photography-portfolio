<?php

namespace App\Providers;

use App\Enums\PermissionArea;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::before(static fn (User $user): ?bool => $user->suspended ? false : null);

        Gate::define('access-admin', fn (User $user): bool => $user->hasAnyAdminAccess());
        Gate::define('verified-session', fn (User $user): bool => $user->hasVerifiedEmail() && $user->hasEnabledTwoFactorAuthentication() && session('auth.two_factor_user') === $user->getKey());
        foreach (PermissionArea::active() as $name => $area) {
            Gate::define($name.'.read', fn (User $user): bool => $user->hasReadAccess($area));
            Gate::define($name.'.manage', fn (User $user): bool => $user->hasFullAccess($area));
        }
    }

    /** @return array<string,bool> */
    public static function abilities(?User $user): array
    {
        $verified = $user?->can('verified-session');
        $abilities = ['access-admin' => $verified && $user->can('access-admin')];
        foreach (array_keys(PermissionArea::active()) as $key) {
            foreach (['read', 'manage'] as $operation) {
                $ability = $key.'.'.$operation;
                $abilities[$ability] = $verified && $user->can($ability);
            }
        }

        return $abilities;
    }
}
