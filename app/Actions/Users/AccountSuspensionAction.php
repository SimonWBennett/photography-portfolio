<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class AccountSuspensionAction
{
    public function __construct(private RecordPermissionsAction $record, private LockAccountAction $lock, private RecordAuthenticationAction $audit) {}

    public function handle(User $actor, User $user, bool $suspended): void
    {
        DB::transaction(function () use ($actor, $user, $suspended): void {
            [$current, $target] = $this->lock->handle($actor, $user);
            Gate::forUser($current)->authorize('changeSuspension', $target);
            $this->change($target, $suspended, $current);
        }, 3);
    }

    public function recordFailure(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $target = User::query()->lockForUpdate()->find($user->id);
            if (! $target || $target->suspended || $target->session_version !== $user->session_version) {
                return;
            }
            $target->failed_login_attempts++;
            if ($target->failed_login_attempts >= config('auth.suspension_threshold')) {
                $this->change($target, true);
            } else {
                $target->saveOrFail();
            }
        }, 3);
    }

    public function completeLogin(User $user, bool $challenged = false): bool
    {
        return DB::transaction(function () use ($user, $challenged): bool {
            $target = User::query()->lockForUpdate()->find($user->id);
            if (! $target || $target->suspended || $target->session_version !== $user->session_version) {
                return false;
            }
            if ($target->failed_login_attempts > 0) {
                $target->failed_login_attempts = 0;
                $target->saveOrFail();
            }

            if ($challenged) {
                $this->audit->handle('two-factor-challenge', $target, $target);
            }
            $this->audit->handle('login', $target, $target);

            return true;
        }, 3);
    }

    public function recover(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $target = User::query()->whereKey($user->id)->where('email', $user->email)->lockForUpdate()->firstOrFail();
            $this->change($target, false);
        }, 3);
    }

    private function change(User $target, bool $suspended, ?User $actor = null): void
    {
        if ($target->suspended === $suspended) {
            return;
        }
        $target->suspended = $suspended;
        if ($suspended) {
            $target->session_version++;
            $target->remember_token = null;
            $operation = $actor ? 'suspend' : 'failed-login-suspension';
        } else {
            $target->failed_login_attempts = 0;
            $operation = $actor ? 'reactivate' : 'console-reactivation';
        }
        $this->record->handle($target, $target->permissions, $operation, $actor);
    }
}
