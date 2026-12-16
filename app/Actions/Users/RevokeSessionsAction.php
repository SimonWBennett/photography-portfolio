<?php

namespace App\Actions\Users;

use App\Enums\PermissionArea;
use App\Models\User;
use App\Support\ImageChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use LogicException;

final class RevokeSessionsAction
{
    public function __construct(private LockAccountAction $lock, private RecordAuthenticationAction $audit) {}

    public function handle(User $actor, ?User $target = null): void
    {
        DB::transaction(function () use ($actor, $target): void {
            [$current, $account] = $this->lock->handle($actor, $target ?? $actor);
            if ($target !== null) {
                Gate::forUser($current)->authorize('revokeSessions', $account);
            }
            $this->invalidateLocked($account);
            $this->audit->handle('sessions-revoked', $account, $current);
        }, 3);
    }

    public function recoverTwoFactor(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $account = User::query()
                ->whereKey($user->id)
                ->where('email', $user->email)
                ->where('session_version', $user->session_version)
                ->lockForUpdate()
                ->firstOrFail();
            $account->two_factor_confirmed_at = null;
            $account->two_factor_secret = null;
            $account->two_factor_recovery_codes = null;
            Password::deleteToken($account);
            $this->invalidateLocked($account);
            $this->audit->handle('two-factor-recovered', $account);
        }, 3);
    }

    /** Caller holds the user row lock and records the reason in the same transaction. */
    public function invalidateLocked(User $account): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Session revocation requires a transaction.');
        }
        $account->session_version++;
        $account->remember_token = null;
        $account->saveOrFail();
        if ($account->hasReadAccess(PermissionArea::IMAGES)) {
            ImageChannel::rotate();
        }
    }
}
