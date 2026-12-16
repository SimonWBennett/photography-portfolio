<?php

namespace App\Actions\Settings;

use App\Actions\Users\LockAccountAction;
use App\Actions\Users\RecordAuthenticationAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class UpdateProfileAction
{
    public function __construct(private LockAccountAction $lock, private RevokeSessionsAction $revoke, private RecordAuthenticationAction $audit) {}

    /** @param array{name:string,email:string} $attributes */
    public function handle(User $user, array $attributes): User
    {
        return DB::transaction(function () use ($user, $attributes): User {
            [$current] = $this->lock->handle($user, $user);
            $current->name = $attributes['name'];
            if ($current->email !== $attributes['email']) {
                Password::deleteToken($current);
                $current->email = $attributes['email'];
                Password::deleteToken($current);
                $current->email_verified_at = null;
                $this->revoke->invalidateLocked($current);
                $this->audit->handle('email-changed', $current, $current);
                DB::afterCommit(fn () => $current->sendEmailVerificationNotification());
            } else {
                $current->saveOrFail();
            }

            return $current;
        }, 3);
    }
}
