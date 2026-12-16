<?php

namespace App\Actions\Users;

use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdatePermissionsAction
{
    public function __construct(private RecordPermissionsAction $record, private LockAccountAction $lock) {}

    public function handle(User $actor, User $user, PermissionBitmap $next): void
    {
        DB::transaction(function () use ($actor, $user, $next): void {
            [$current, $target] = $this->lock->handle($actor, $user);
            Gate::forUser($current)->authorize('assignPermissions', $target);
            if ($next->exceeds($current->permissions)) {
                throw new AuthorizationException;
            }
            $this->record->handle($target, $next, 'assign', $current);
        }, 3);
    }
}
