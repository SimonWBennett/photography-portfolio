<?php

use App\Actions\Users\AccountSuspensionAction;
use App\Models\User;
use App\Support\ImageChannel;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->withoutVite();
});

it('suspends on the third consecutive failed password and rejects correct credentials', function () {
    $user = User::factory()->create();
    expect($user->fresh()->suspended)->toBeFalse();
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->postJson('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertInvalid('email');
        expect($user->refresh()->failed_login_attempts)->toBe($attempt)
            ->and($user->suspended)->toBe($attempt === 3);
    }
    $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertInvalid('email');
    $this->assertGuest();
    $this->assertDatabaseHas('permission_audits', ['user_id' => $user->id, 'operation' => 'failed-login-suspension', 'actor_id' => null]);
});

it('counts failures across password and second factor checks and honours the configured limit', function () {
    config(['auth.suspension_threshold' => 2]);
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'bad'])->assertInvalid('email');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $this->postJson(route('two-factor.login.store'), ['recovery_code' => 'wrong'])->assertInvalid('recovery_code');
    expect($user->fresh()->suspended)->toBeTrue();
    $this->postJson(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertUnauthorized();
    $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertInvalid('email')->assertSessionMissing('login.id');
    $this->assertGuest();
    expect($user->fresh()->recoveryCodes())->toContain('recovery-code-1');
});

it('resets consecutive failures only after the challenge succeeds', function () {
    $user = User::factory()->withTwoFactor()->create([
        'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
    ]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->postJson(route('two-factor.login.store'), ['code' => 'wrong'])->assertInvalid('code');
    expect($user->fresh()->failed_login_attempts)->toBe(1);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirectToRoute('home');
    expect($user->fresh()->failed_login_attempts)->toBe(0);
    $this->post('/logout');
    $this->post('/login', ['email' => $user->email, 'password' => 'bad'])->assertInvalid('email');
    expect($user->fresh()->failed_login_attempts)->toBe(1);
});

it('allows full user managers to suspend and reactivate members without changing permissions', function () {
    $actor = User::factory()->withTwoFactor()->create(['permissions' => '03']);
    $user = User::factory()->create(['failed_login_attempts' => 2]);
    $this->actingAs($actor)->withSession(['auth.two_factor_user' => $actor->id]);
    $this->get(route('admin.users.show', $user))->assertInertia(fn (Assert $page) => $page->where('account.canChangeSuspension', true)->where('account.suspended', false));
    $this->patch(route('admin.users.suspend', $user), ['permissions' => 'FFFF'])->assertRedirectToRoute('admin.users.show', $user);
    $this->getJson(route('admin.users.show', $user))->assertJsonPath('data.suspended', true)->assertJsonMissingPath('data.failed_login_attempts');
    expect($user->fresh()->suspended)->toBeTrue();
    $this->patch(route('admin.users.reactivate', $user))->assertRedirectToRoute('admin.users.show', $user);
    expect($user->refresh()->suspended)->toBeFalse()->and($user->failed_login_attempts)->toBe(0)->and($user->permissions->hex())->toBe('00');
    foreach (['suspend', 'reactivate'] as $operation) {
        $this->assertDatabaseHas('permission_audits', ['actor_id' => $actor->id, 'user_id' => $user->id, 'operation' => $operation]);
    }
});

it('rejects self suspension, protected accounts and insufficient authority', function (string $permissions, string $target) {
    $actor = User::factory()->withTwoFactor()->create(['permissions' => $permissions]);
    $user = $target === 'self' ? $actor : User::factory()->create(['permissions' => $target]);
    $this->actingAs($actor)->withSession(['auth.two_factor_user' => $actor->id]);
    foreach (['suspend', 'reactivate'] as $operation) {
        $this->patchJson(route('admin.users.'.$operation, $user))->assertForbidden();
    }
    $this->assertDatabaseEmpty('permission_audits');
})->with([['01', '00'], ['C000', '00'], ['03', 'C3FF'], ['C3FF', 'self']]);

it('retires active sessions and private image subscriptions even after reactivation', function () {
    $manager = User::factory()->administrator()->create();
    $user = User::factory()->withTwoFactor()->create(['permissions' => '40']);
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
    $this->get('/admin/photos')->assertOk();
    $old = ImageChannel::name();
    $action = app(AccountSuspensionAction::class);
    $action->handle($manager, $user, true);
    expect(ImageChannel::name())->not->toBe($old);
    $action->handle($manager, $user, false);
    auth()->forgetGuards();
    $this->getJson('/admin/photos')->assertUnauthorized();
    $this->assertGuest();
    expect($user->fresh()->permissions->hex())->toBe('40');
});

it('blocks suspended sessions before any account settings changes', function () {
    $user = User::factory()->withTwoFactor()->create(['suspended' => true, 'permissions' => 'C3FF']);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id])
        ->patchJson(route('admin.profile.update'), ['name' => 'Changed', 'email' => $user->email])->assertUnauthorized();
    expect($user->fresh()->name)->toBe($user->name);
    $this->assertGuest();
});

it('recovers a suspended administrator through the console without bypassing two factor login', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create(['suspended' => true, 'failed_login_attempts' => 3]);
    $this->artisan('app:reactivate-user', ['id' => $user->id])->expectsConfirmation("Reactivate #{$user->id} ({$user->email})?", 'yes')->assertSuccessful();
    expect($user->refresh()->suspended)->toBeFalse()->and($user->failed_login_attempts)->toBe(0)->and($user->can('permissions.manage'))->toBeTrue();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $this->assertGuest();
});

it('refuses reactivation for invalid, missing and active accounts', function () {
    $user = User::factory()->create(['failed_login_attempts' => 1]);
    foreach (['invalid', $user->id + 1, $user->id] as $id) {
        $this->artisan('app:reactivate-user', ['id' => $id])
            ->expectsOutputToContain('No suspended user found with that ID.')->assertFailed();
    }

    expect($user->fresh()->failed_login_attempts)->toBe(1);
    $this->assertDatabaseEmpty('permission_audits');
});

it('keeps the account suspended when console recovery is declined', function () {
    $user = User::factory()->create(['suspended' => true, 'failed_login_attempts' => 3]);

    $this->artisan('app:reactivate-user', ['id' => $user->id])
        ->expectsConfirmation("Reactivate #{$user->id} ({$user->email})?", 'no')->assertFailed();

    expect($user->refresh()->suspended)->toBeTrue()->and($user->failed_login_attempts)->toBe(3);
    $this->assertDatabaseEmpty('permission_audits');
});

it('clears an outstanding challenge and redirects to login after revocation', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $user->increment('session_version');

    $this->get(route('two-factor.login'))->assertRedirectToRoute('login')->assertSessionMissing('login');
    $this->assertGuest();
});
