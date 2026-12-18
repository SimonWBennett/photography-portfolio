<?php

use App\Actions\Users\AccountSuspensionAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Models\User;
use App\Support\ImageChannel;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schedule;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->withoutVite();
});

it('ignores authentication failures outside login and verification events for unrelated identities', function () {
    $user = User::factory()->create(['failed_login_attempts' => 2]);

    event(new Failed('web', $user, []));
    event(new Verified(Mockery::mock(MustVerifyEmail::class)));

    expect($user->refresh()->failed_login_attempts)->toBe(2)->and($user->suspended)->toBeFalse();
    $this->assertDatabaseEmpty('authentication_audits');
    $this->assertDatabaseEmpty('permission_audits');
});

it('attributes successes and failures without retaining credentials or unverified identifiers', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->postJson('/login', ['email' => 'unknown@example.org', 'password' => 'never-store-this'])->assertInvalid('email');
    $this->postJson('/login', ['email' => $user->email, 'password' => 'never-store-this'])->assertInvalid('email');
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->postJson(route('two-factor.login.store'), ['recovery_code' => 'bad-recovery'])->assertInvalid('recovery_code');
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
    $this->post('/logout');
    $rows = DB::table('authentication_audits')->orderBy('id')->get();
    expect($rows->pluck('event')->all())->toBe(['password-failed', 'password-failed', 'two-factor-failed', 'two-factor-challenge', 'login', 'logout'])
        ->and($rows->pluck('outcome')->all())->toBe(['failure', 'failure', 'failure', 'success', 'success', 'success'])
        ->and($rows->first()->user_id)->toBeNull()
        ->and($rows->skip(1)->pluck('user_id')->unique()->all())->toBe([$user->id])
        ->and($rows->toJson())->not->toContain('unknown@example.org', $user->email, 'never-store-this', 'bad-recovery', 'recovery-code-1', $user->remember_token, $user->two_factor_secret);
});

it('records confirmed enrolment and regeneration exactly once', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->postJson(route('two-factor.enable'))->assertSuccessful();
    $secret = $this->getJson(route('two-factor.secret-key'))->json('secretKey');
    $this->postJson(route('two-factor.confirm'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertSuccessful();
    $this->postJson(route('two-factor.regenerate-recovery-codes'))->assertSuccessful();
    expect(DB::table('authentication_audits')->where('actor_id', $user->id)->orderBy('id')->pluck('event')->all())->toBe(['login', 'two-factor-enrolled', 'recovery-codes-regenerated']);
});

it('invalidates current and prior logins after a password change', function () {
    $user = User::factory()->withTwoFactor()->create();
    $token = Password::createToken($user);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id]);
    $data = ['password' => 'safe-new-password', 'password_confirmation' => 'safe-new-password'];
    $this->putJson(route('admin.user-password.update'), [...$data, 'current_password' => 'incorrect'])->assertInvalid('current_password');
    $this->put(route('admin.user-password.update'), [...$data, 'current_password' => 'password'])->assertRedirectToRoute('login');
    $this->assertGuest();
    expect($user->refresh()->session_version)->toBe(1)->and(Password::tokenExists($user, $token))->toBeFalse()
        ->and(Hash::check('safe-new-password', $user->password))->toBeTrue();
    $this->assertDatabaseHas('authentication_audits', ['event' => 'password-changed', 'actor_id' => $user->id, 'user_id' => $user->id]);
});

it('keeps password help responses uniform and invalidates sessions and the used token on reset', function () {
    Notification::fake();
    $user = User::factory()->withTwoFactor()->create(['permissions' => '40']);
    $known = $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()->json();
    $this->postJson('/forgot-password', ['email' => 'missing@example.org'])->assertOk()->assertExactJson($known);
    Notification::assertSentTo($user, ResetPassword::class);
    $token = Password::createToken($user);
    $remember = $user->remember_token;
    $oldChannel = ImageChannel::name();
    $payload = ['token' => $token, 'email' => $user->email, 'password' => 'another-new-password', 'password_confirmation' => 'another-new-password'];
    $this->postJson('/reset-password', $payload)->assertSuccessful();
    $this->postJson('/reset-password', $payload)->assertInvalid('email');
    expect($user->refresh()->session_version)->toBe(1)->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($user->permissions->hex())->toBe('40')->and(ImageChannel::name())->not->toBe($oldChannel)
        ->and($user->remember_token)->not->toBe($remember);
    $this->assertDatabaseHas('authentication_audits', ['event' => 'password-reset', 'actor_id' => null, 'user_id' => $user->id]);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id, 'auth.session_version' => 0])->getJson('/admin')->assertUnauthorized();
});

it('rolls back revocation and recovery when auditing fails', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    $channel = ImageChannel::name();
    DB::statement("CREATE TRIGGER fail_auth_audit BEFORE INSERT ON authentication_audits BEGIN SELECT RAISE(ABORT,'audit failed'); END");
    expect(fn () => app(RevokeSessionsAction::class)->recoverTwoFactor($user))->toThrow(QueryException::class);
    expect($user->refresh()->session_version)->toBe(0)->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and(ImageChannel::name())->toBe($channel);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('fails closed when login auditing fails', function () {
    $user = User::factory()->withTwoFactor()->create();
    $codes = $user->two_factor_recovery_codes;
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    DB::statement("CREATE TRIGGER fail_login_audit BEFORE INSERT ON authentication_audits BEGIN SELECT RAISE(ABORT,'audit failed'); END");
    $this->postJson(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertServerError()->assertSessionMissing('auth.two_factor_user');
    auth()->forgetGuards();
    $this->getJson('/admin')->assertUnauthorized();
    expect($user->fresh()->two_factor_recovery_codes)->toBe($codes);
    $this->assertDatabaseEmpty('authentication_audits');
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('rotates the session on successful password confirmation and audits both outcomes', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id]);
    $this->postJson(route('password.confirm.store'), ['password' => 'no'])->assertInvalid('password');
    $session = session()->getId();
    $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertSuccessful();
    expect(session()->getId())->not->toBe($session)
        ->and(DB::table('authentication_audits')->where('actor_id', $user->id)->where('event', 'password-confirmation')->orderBy('id')->pluck('outcome')->all())->toBe(['failure', 'success']);
});

it('expires only old authentication records and leaves channel generations intact', function () {
    $reader = User::factory()->administrator()->withTwoFactor()->create();
    $manager = User::factory()->administrator()->withTwoFactor()->create();
    $this->travel(-91)->days();
    app(AccountSuspensionAction::class)->handle($manager, $reader, true);
    app(RevokeSessionsAction::class)->handle($manager);
    $this->travelBack();
    app(RevokeSessionsAction::class)->handle($manager->fresh());
    $channel = ImageChannel::name();
    $this->assertDatabaseCount('authentication_audits', 2);
    collect(Schedule::events())->sole('description', 'prune-authentication-audits')->run($this->app);
    $this->assertDatabaseCount('authentication_audits', 1);
    $this->assertDatabaseCount('permission_audits', 1);
    expect(ImageChannel::name())->toBe($channel);
});
