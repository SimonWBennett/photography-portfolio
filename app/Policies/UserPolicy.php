<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $actor, User $user): bool
    {
        return $actor->can('users.manage') && ($actor->is($user) || ! $user->hasAnyAdminAccess());
    }

    public function assignPermissions(User $actor, User $user): bool
    {
        return $actor->can('permissions.manage') && ! $actor->is($user) && ! $user->permissions->exceeds($actor->permissions);
    }

    public function changeSuspension(User $actor, User $user): bool
    {
        return $actor->can('users.manage')
        && ! $actor->is($user)
        && ! $user->permissions->exceeds($actor->permissions);
    }

    public function revokeSessions(User $actor, User $user): bool
    {
        return $this->changeSuspension($actor, $user);
    }

    public function delete(User $actor, User $user): bool
    {
        return $actor->is($user) && ! $actor->can('permissions.manage');
    }
}
