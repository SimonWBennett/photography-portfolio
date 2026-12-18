<?php

use App\Actions\Users\RevokeSessionsAction;
use App\Actions\Users\UpdatePermissionsAction;
use App\Data\PermissionBitmap;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Support\ImageChannel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->withoutVite();
});

function securitySession(User $user): void
{
    test()->actingAs($user)->withSession(['auth.two_factor_user' => $user->id, 'auth.session_version' => $user->session_version, 'auth.password_confirmed_at' => time()]);
}

it('clears both factors without changing account status, password or grants', function (bool $suspended) {
    $user = User::factory()->administrator()->withTwoFactor()->create(['suspended' => $suspended]);
    $before = $user->only(['password', 'suspended', 'email', 'email_verified_at']);
    $token = Password::createToken($user);
    $channel = ImageChannel::name();
    $this->artisan('app:recover-two-factor', ['id' => $user->id])
        ->expectsOutput("Account #{$user->id} - {$user->name} ({$user->email})")
        ->expectsConfirmation('Identity verified independently? Reset two-factor authentication and revoke all sessions?', 'yes')
        ->assertSuccessful();
    expect($user->refresh()->only(array_keys($before)))->toEqual($before)
        ->and($user->permissions->hex())->toBe('CFFF')
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_recovery_codes)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->remember_token)->toBeNull()
        ->and($user->session_version)->toBe(1)
        ->and(Password::tokenExists($user, $token))->toBeFalse()
        ->and(ImageChannel::name())->not->toBe($channel);
    $this->assertGuest();
    $this->assertDatabaseHas('authentication_audits', ['event' => 'two-factor-recovered', 'user_id' => $user->id, 'actor_id' => null, 'outcome' => 'success']);
    if (! $suspended) {
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('admin.home');
        $this->get('/admin')->assertRedirectToRoute('two-factor.setup');
        $this->getJson(route('two-factor.recovery-codes'))->assertForbidden();
        $this->get('/two-factor-setup')->assertOk();
    }
})->with([true, false]);

it('rejects unknown IDs and cancelled recovery', function () {
    $user = User::factory()->withTwoFactor()->create();
    foreach (['invalid', '0', '100000'] as $id) {
        $this->artisan('app:recover-two-factor', ['id' => $id])->assertFailed();
    }
    $this->artisan('app:recover-two-factor', ['id' => $user->id])->expectsConfirmation('Identity verified independently? Reset two-factor authentication and revoke all sessions?', 'no')->assertFailed();
    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->assertDatabaseEmpty('authentication_audits');
});

it('rejects stale challenges before consuming the code', function (string $operation) {
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $revoke = app(RevokeSessionsAction::class);
    if ($operation === 'recover') {
        $revoke->recoverTwoFactor($user);
    } else {
        $revoke->handle($user);
    }
    $this->postJson(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertUnauthorized()->assertSessionMissing('login.id');
    $this->postJson(route('two-factor.login.store'), ['code' => '123456'])->assertUnprocessable();
    $this->assertGuest();
})->with(['recover', 'revoke']);

it('revokes self including the current session and denies unexpected fields', function () {
    $user = User::factory()->withTwoFactor()->create();
    securitySession($user);
    $this->deleteJson(route('admin.sessions.destroy'), ['permissions' => 'FFFF', 'user_id' => 5])->assertInvalid(['permissions', 'user_id']);
    $this->delete(route('admin.sessions.destroy'))->assertRedirectToRoute('login');
    $this->assertGuest();
    expect($user->fresh()->session_version)->toBe(1);
    $this->assertDatabaseHas('authentication_audits', ['event' => 'sessions-revoked', 'actor_id' => $user->id, 'user_id' => $user->id]);
});

it('requires recent password confirmation and a verified factor for session revocation', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    $other = User::factory()->create();
    foreach ([route('admin.sessions.destroy'), route('admin.users.sessions.destroy', $other)] as $uri) {
        securitySession($user);
        $this->withSession(['auth.password_confirmed_at' => time() - 301])->deleteJson($uri)->assertStatus(423);
        $this->withSession(['auth.two_factor_user' => null])->deleteJson($uri)->assertUnauthorized();
    }
    $this->assertDatabaseMissing('authentication_audits', ['event' => 'sessions-revoked']);
    $this->assertDatabaseCount('authentication_audits', 2);
});

it('lets a scoped manager revoke credentials without changing any other security state', function (bool $suspended) {
    $manager = User::factory()->administrator()->withTwoFactor()->create();
    $user = User::factory()->withTwoFactor()->create(['permissions' => '40', 'suspended' => $suspended]);
    $before = $user->only(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'suspended']);
    $channel = ImageChannel::name();
    securitySession($manager);
    $this->get(route('admin.users.show', $user))->assertInertia(fn (Assert $p) => $p->where('account.canRevokeSessions', true)->missing('account.session_version')->missing('account.failed_login_attempts'));
    $this->delete(route('admin.users.sessions.destroy', $user))->assertRedirectToRoute('admin.users.show', $user);
    $this->assertAuthenticatedAs($manager);
    expect($user->refresh()->only(array_keys($before)))->toEqual($before)
        ->and($user->permissions->hex())->toBe('40')->and($user->session_version)->toBe(1)
        ->and($user->remember_token)->toBeNull()->and(ImageChannel::name())->not->toBe($channel);
    $this->assertDatabaseHas('authentication_audits', ['event' => 'sessions-revoked', 'actor_id' => $manager->id, 'user_id' => $user->id]);
})->with([true, false]);

it('denies unauthorised revocation', function (string $scope, string $target) {
    $manager = User::factory()->withTwoFactor()->create(['permissions' => $scope]);
    $user = $target === 'self' ? $manager : User::factory()->create(['permissions' => $target]);
    securitySession($manager);
    $this->deleteJson(route('admin.users.sessions.destroy', $user))->assertForbidden();
    expect($user->fresh()->session_version)->toBe(0);
})->with([['01', '00'], ['03', 'C000'], ['C000', '00'], ['C3FF', 'self']]);

it('invalidates existing sessions and stale management decisions', function (string $operation) {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    $other = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
    $this->get('/admin')->assertOk();
    $revoke = app(RevokeSessionsAction::class);
    if ($operation === 'recover') {
        $revoke->recoverTwoFactor($user);
    } else {
        $revoke->handle($user);
    }
    auth()->forgetGuards();
    $this->getJson('/admin')->assertUnauthorized();
    expect(fn () => app(UpdatePermissionsAction::class)->handle($user, $other, PermissionBitmap::administrator()))->toThrow(AuthorizationException::class);
})->with(['recover', 'revoke']);

it('rejects a session revocation without CSRF proof', function () {
    $user = User::factory()->withTwoFactor()->create();
    securitySession($user);
    $this->app['env'] = 'local';
    try {
        $this->deleteJson(route('admin.sessions.destroy'))->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($user->fresh()->session_version)->toBe(0);
});

it('audits denied account actions and exposes no audit mutation endpoints', function () {
    $reader = User::factory()->withTwoFactor()->create(['permissions' => '01']);
    $target = User::factory()->create();
    securitySession($reader);
    $this->deleteJson(route('admin.users.sessions.destroy', $target))->assertForbidden();
    $this->deleteJson('/admin/authentication-audits/1')->assertNotFound();
    $this->patchJson('/admin/authentication-audits/1', ['event' => 'login'])->assertNotFound();
    $this->assertDatabaseHas('authentication_audits', ['event' => 'denied.admin.users.sessions.destroy', 'actor_id' => $reader->id, 'user_id' => $target->id, 'outcome' => 'failure']);
});

it('refreshes account capabilities on a partial reload after a demotion', function () {
    $actor = User::factory()->withTwoFactor()->create(['permissions' => '03']);
    $target = User::factory()->create();
    securitySession($actor);
    $this->get(route('admin.users.show', $target))->assertInertia(fn (Assert $page) => $page->where('account.canRevokeSessions', true));
    $actor->permissions = '01';
    $actor->save();
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'admin/users/show', 'X-Inertia-Partial-Data' => 'auth', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request())])
        ->get(route('admin.users.show', $target))->assertOk()->assertJsonPath('props.account.canRevokeSessions', false)->assertJsonPath('props.editable', false);
});

it('rejects the previous authenticator and recovery codes after fresh enrolment', function () {
    $otp = app(Google2FA::class);
    $oldSecret = $otp->generateSecretKey();
    $user = User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($oldSecret)]);
    app(RevokeSessionsAction::class)->recoverTwoFactor($user);
    $credentials = ['email' => $user->email, 'password' => 'password'];
    $this->post('/login', $credentials);
    $this->postJson(route('two-factor.enable'))->assertSuccessful();
    $newSecret = $this->getJson(route('two-factor.secret-key'))->json('secretKey');
    expect($newSecret)->not->toBe($oldSecret);
    $this->postJson(route('two-factor.confirm'), ['code' => $otp->getCurrentOtp($newSecret)])->assertSuccessful();
    $this->post('/logout');
    $this->post('/login', $credentials)->assertRedirectToRoute('two-factor.login');
    $this->postJson(route('two-factor.login.store'), ['code' => $otp->getCurrentOtp($oldSecret)])->assertInvalid('code');
    $this->postJson(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertInvalid('recovery_code');
    $this->assertGuest();
});

it('uses the password step time for recent confirmation even after a delayed challenge', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $this->travel(6)->minutes();
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirectToRoute('home');
    $this->deleteJson(route('admin.sessions.destroy'))->assertStatus(423);
    $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertSuccessful();
    $this->delete(route('admin.sessions.destroy'))->assertRedirectToRoute('login');
});

it('returns 500 and rolls back factor changes when a security operation returns a server error', function () {
    $user = User::factory()->withTwoFactor()->create();
    securitySession($user);
    Exceptions::fake();
    Route::getRoutes()->getByName('two-factor.regenerate-recovery-codes')->uses(function () use ($user) {
        User::whereKey($user)->update(['two_factor_recovery_codes' => null]);

        return response('Internal failure', 500);
    });

    $this->postJson(route('two-factor.regenerate-recovery-codes'))
        ->assertInternalServerError()->assertSessionMissing('auth.two_factor_user')
        ->assertSessionMissing('auth.password_confirmed_at');

    Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Account security operation failed.');
    expect($user->fresh()->two_factor_recovery_codes)->toBe($user->two_factor_recovery_codes);
    $this->assertDatabaseEmpty('authentication_audits');
});

it('returns 401 if the account is revoked between authentication and the security write', function () {
    $user = User::factory()->withTwoFactor()->create();
    securitySession($user);
    User::whereKey($user)->increment('session_version');

    $this->postJson(route('two-factor.regenerate-recovery-codes'))
        ->assertUnauthorized()->assertSessionMissing('auth.two_factor_user');

    expect($user->fresh()->two_factor_recovery_codes)->toBe($user->two_factor_recovery_codes);
    $this->assertDatabaseEmpty('authentication_audits');
});

it('keeps returning 403 after the denial audit limit and resumes recording after a minute', function () {
    $this->freezeTime();
    $reader = User::factory()->withTwoFactor()->create(['permissions' => '01']);
    $target = User::factory()->create();
    securitySession($reader);
    $url = route('admin.users.suspend', $target);

    for ($attempt = 0; $attempt < 11; $attempt++) {
        $this->patchJson($url)->assertForbidden();
    }
    $this->assertDatabaseCount('authentication_audits', 10);

    $this->travel(61)->seconds();
    $this->patchJson($url)->assertForbidden();
    $this->assertDatabaseCount('authentication_audits', 11);
    expect($target->fresh()->suspended)->toBeFalse();
});
