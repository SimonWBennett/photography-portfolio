<?php

namespace App\Actions\Users;

use App\Data\UserUpdateData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateUserAction
{
    public function __construct(private LockAccountAction $lock) {}

    public function handle(User $actor, User $user, UserUpdateData $data): void
    {
        DB::transaction(function () use ($actor, $user, $data): void {
            [$current, $target] = $this->lock->handle($actor, $user);
            Gate::forUser($current)->authorize('update', $target);
            $target->update(['name' => $data->name]);
        }, 3);
    }
}
