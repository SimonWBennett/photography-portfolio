<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use LogicException;

final class LockAccountAction
{
    /** @return array{User,User} */
    public function handle(User $actor, User $target): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Account locks require a transaction.');
        }
        $accounts = User::query()->whereKey([$actor->id, $target->id])->orderBy('id')->lockForUpdate()->get();
        $current = $accounts->findOrFail($actor->id);
        if ($current->suspended || ! $current->hasVerifiedEmail() || $current->session_version !== $actor->session_version) {
            throw new AuthorizationException;
        }

        return [$current, $accounts->findOrFail($target->id)];
    }
}
