<?php

namespace App\Actions\Settings;

use App\Actions\Users\LockAccountAction;
use App\Actions\Users\RecordPermissionsAction;
use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;

class DeleteProfileAction
{
    public function __construct(private RecordPermissionsAction $record, private LockAccountAction $lock) {}

    public function handle(User $user, Session $session): void
    {
        DB::transaction(function () use ($user): void {
            [$target] = $this->lock->handle($user, $user);
            Gate::forUser($target)->authorize('delete', $target);
            if ($target->hasAnyAdminAccess()) {
                $this->record->handle($target, PermissionBitmap::fromHex('00'), 'delete', $target);
            }
            Password::deleteToken($target);
            $target->delete();
        }, 3);
        Auth::logout();

        $session->invalidate();
        $session->regenerateToken();
    }
}
