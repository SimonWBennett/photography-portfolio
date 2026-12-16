<?php

namespace App\Actions\Settings;

use App\Actions\Users\LockAccountAction;
use App\Actions\Users\RecordAuthenticationAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class UpdatePasswordAction
{
    public function __construct(private LockAccountAction $lock, private RevokeSessionsAction $revoke, private RecordAuthenticationAction $audit) {}

    public function handle(User $user, #[\SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            [$current] = $this->lock->handle($user, $user);
            $current->password = $password;
            Password::deleteToken($current);
            $this->revoke->invalidateLocked($current);
            $this->audit->handle('password-changed', $current, $current);
        }, 3);
    }
}
