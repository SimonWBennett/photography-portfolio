<?php

use App\Models\User;
use App\Support\ImageChannel;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('retires reset links for both email addresses on a change without affecting another user', function () {
    Notification::fake();
    $user = User::factory()->withTwoFactor()->create(['email' => 'old@example.org']);
    $oldIdentity = $user->fresh();
    $newIdentity = User::factory()->make(['email' => 'new@example.org']);
    $other = User::factory()->create();
    $oldToken = Password::createToken($oldIdentity);
    $newToken = Password::createToken($newIdentity);
    $otherToken = Password::createToken($other);

    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id, 'auth.password_confirmed_at' => time()])
        ->patch(route('admin.profile.update'), ['name' => $user->name, 'email' => $newIdentity->email])
        ->assertRedirectToRoute('verification.notice');

    expect($user->fresh()->email)->toBe('new@example.org')
        ->and(Password::tokenExists($oldIdentity, $oldToken))->toBeFalse()
        ->and(Password::tokenExists($newIdentity, $newToken))->toBeFalse()
        ->and(Password::tokenExists($other, $otherToken))->toBeTrue();
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

it('rejects an expired reset link without revoking sessions or changing the password', function () {
    $this->freezeSecond();
    $user = User::factory()->administrator()->create();
    $token = Password::createToken($user);
    $channel = ImageChannel::name();
    $this->travel(61)->minutes();

    $this->postJson(route('password.update'), [
        'email' => $user->email, 'token' => $token,
        'password' => 'new-test-password', 'password_confirmation' => 'new-test-password',
    ])->assertUnprocessable()->assertInvalid(['email' => __('passwords.token')]);

    expect($user->fresh()->password)->toBe($user->password)
        ->and($user->fresh()->session_version)->toBe(0)->and(ImageChannel::name())->toBe($channel);
    $this->assertDatabaseEmpty('authentication_audits');
});

it('keeps a reset link usable after an audit failure rolls back a password reset', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    $channel = ImageChannel::name();
    $token = Password::createToken($user);
    $payload = [
        'email' => $user->email, 'token' => $token,
        'password' => 'new-test-password', 'password_confirmation' => 'new-test-password',
    ];
    Exceptions::fake();
    DB::statement("CREATE TRIGGER reject_reset BEFORE INSERT ON authentication_audits WHEN NEW.event = 'password-reset' BEGIN SELECT RAISE(ABORT, 'reset audit failed'); END");

    $this->postJson(route('password.update'), $payload)->assertInternalServerError();

    Exceptions::assertReported(fn (QueryException $error) => str_contains($error->getMessage(), 'reset audit failed'));
    $unchanged = $user->fresh();
    expect($unchanged->password)->toBe($user->password)->and($unchanged->session_version)->toBe(0)
        ->and($unchanged->remember_token)->toBe($user->remember_token)->and(ImageChannel::name())->toBe($channel)
        ->and(Password::tokenExists($unchanged, $token))->toBeTrue();
    $this->assertDatabaseEmpty('authentication_audits');

    DB::statement('DROP TRIGGER reject_reset');
    $this->postJson(route('password.update'), $payload)->assertSuccessful();
    expect($user->fresh()->session_version)->toBe(1)->and(Password::tokenExists($user, $token))->toBeFalse();
    $this->assertDatabaseCount('authentication_audits', 1);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');
