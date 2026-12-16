<?php

namespace App\Actions\Users;

use App\Data\UserUpdateData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateUserAction
{
    public function handle(User $actor, User $user, UserUpdateData $data): void
    {
        DB::transaction(function () use ($actor, $user, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            Gate::forUser($actor)->authorize('update', $target);
            $target->update(['name' => $data->name]);
        }, 3);
    }
}
