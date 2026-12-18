<?php

use App\Actions\Users\AccountSuspensionAction;
use App\Actions\Users\LockAccountAction;
use App\Actions\Users\RecordPermissionsAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

it('refuses account operations outside a transaction', function (string $operation, string $message) {
    $user = User::factory()->create();
    $connection = DB::getDefaultConnection();
    // RefreshDatabase holds the default connection in a transaction.
    config(['database.connections.unlocked' => ['driver' => 'sqlite', 'database' => ':memory:']]);
    DB::setDefaultConnection('unlocked');
    try {
        expect(fn () => match ($operation) {
            'lock' => app(LockAccountAction::class)->handle($user, $user),
            'permissions' => app(RecordPermissionsAction::class)->handle($user, PermissionBitmap::administrator(), 'assign'),
            'sessions' => app(RevokeSessionsAction::class)->invalidateLocked($user),
        })->toThrow(LogicException::class, $message);
    } finally {
        DB::setDefaultConnection($connection);
        DB::purge('unlocked');
    }
    expect($user->isDirty())->toBeFalse();
})->with([
    ['lock', 'Account locks require a transaction.'],
    ['permissions', 'Permission writes require a transaction.'],
    ['sessions', 'Session revocation requires a transaction.'],
]);

it('rolls back session revocation if the image channel cannot rotate', function () {
    $user = User::factory()->administrator()->create();
    $remember = $user->remember_token;
    DB::table('image_channel_state')->where('id', 1)->delete();

    expect(fn () => app(RevokeSessionsAction::class)->handle($user))
        ->toThrow(RuntimeException::class, 'Image channel state missing.');

    expect($user->refresh()->session_version)->toBe(0)->and($user->remember_token)->toBe($remember);
    $this->assertDatabaseEmpty('authentication_audits');
});

it('does not recover a different account identity after an email change', function () {
    $user = User::factory()->withTwoFactor()->create(['suspended' => true]);
    User::whereKey($user)->update(['email' => 'changed@example.test']);

    expect(fn () => app(AccountSuspensionAction::class)->recover($user))->toThrow(ModelNotFoundException::class)
        ->and(fn () => app(RevokeSessionsAction::class)->recoverTwoFactor($user))->toThrow(ModelNotFoundException::class);

    expect($user->refresh()->suspended)->toBeTrue()->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->assertDatabaseEmpty('authentication_audits');
    $this->assertDatabaseEmpty('permission_audits');
});

it('ignores login failures from a revoked session', function () {
    $user = User::factory()->create(['failed_login_attempts' => 2]);
    User::whereKey($user)->increment('session_version');

    app(AccountSuspensionAction::class)->recordFailure($user);

    expect($user->refresh()->failed_login_attempts)->toBe(2)->and($user->suspended)->toBeFalse();
    $this->assertDatabaseEmpty('permission_audits');
});

it('does not repeat revocation or auditing when a suspended account is suspended again', function () {
    $admin = User::factory()->administrator()->create();
    $user = User::factory()->create(['suspended' => true, 'session_version' => 1]);

    app(AccountSuspensionAction::class)->handle($admin, $user, true);

    expect($user->refresh()->suspended)->toBeTrue()->and($user->session_version)->toBe(1);
    $this->assertDatabaseEmpty('permission_audits');
});
