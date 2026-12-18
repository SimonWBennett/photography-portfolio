<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    Notification::fake();
});

function signedVerification(User $user, int $minutes = 30): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), ['id' => $user->id, 'hash' => sha1($user->email)]);
}

it('takes an administrator created on the console through verification before enrolment', function () {
    $this->artisan('app:create-first-admin')->expectsQuestion('Name', 'First Admin')->expectsQuestion('Email', 'admin@example.org')->expectsQuestion('Password', 'long-test-password')->expectsQuestion('Confirm password', 'long-test-password')->assertSuccessful();
    $user = User::sole();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->post('/login', ['email' => $user->email, 'password' => 'long-test-password'])->assertRedirectToRoute('verification.notice');
    $this->get(route('verification.notice'))->assertInertia(fn (Assert $p) => $p->component('auth/verify-email')->where('auth.abilities.access-admin', false));
    $this->get('/admin')->assertRedirectToRoute('verification.notice');
    $this->get('/two-factor-setup')->assertRedirectToRoute('verification.notice');
    $this->postJson(route('two-factor.enable'))->assertForbidden();
    $this->get(signedVerification($user))->assertRedirectToRoute('two-factor.setup');
    $this->get(route('two-factor.setup'))->assertOk();
    $this->postJson(route('two-factor.enable'))->assertSuccessful();
    $this->assertDatabaseHas('authentication_audits', ['user_id' => $user->id, 'event' => 'email-verified']);
});

it('returns 204 and clears the intended destination after JSON email verification', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->withSession(['url.intended' => route('admin.home')])
        ->getJson(signedVerification($user))->assertNoContent()->assertSessionMissing('url.intended');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertDatabaseHas('authentication_audits', ['user_id' => $user->id, 'event' => 'email-verified']);
});

it('keeps the intended signed URL across guest login', function () {
    $user = User::factory()->unverified()->create();
    $url = signedVerification($user);
    $this->get($url)->assertRedirectToRoute('login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($url);
    $this->get($url)->assertRedirectToRoute('two-factor.setup');
});

it('rejects tampered expired mismatched and stale verification URLs', function () {
    $user = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();
    $url = signedVerification($user);
    $this->actingAs($user)->get($url.'&unexpected=1')->assertForbidden();
    $this->get(signedVerification($user, -1))->assertForbidden();
    $this->get(signedVerification($other))->assertForbidden();
    $user->update(['email' => 'new@example.org']);
    $this->get($url)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    $this->assertDatabaseEmpty('authentication_audits');
});

it('limits resends and blocks unverified protected pages despite a confirmed authenticator', function () {
    $user = User::factory()->unverified()->administrator()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirectToRoute('verification.notice');
    foreach (['/admin', '/admin/settings/profile', '/admin/users', route('two-factor.recovery-codes')] as $uri) {
        $this->getJson($uri)->assertForbidden();
    }
    for ($i = 0; $i < 6; $i++) {
        $this->postJson(route('verification.send'))->assertSuccessful();
    }
    $this->postJson(route('verification.send'))->assertTooManyRequests();
    Notification::assertSentToTimes($user, VerifyEmail::class, 6);
    $this->get(signedVerification($user))->assertRedirectToRoute('admin.home');
    $this->get('/admin')->assertOk();
});

it('rejects suspended verification before processing the signature', function () {
    $user = User::factory()->unverified()->create(['suspended' => true]);
    $this->actingAs($user)->getJson(signedVerification($user))->assertUnauthorized();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('keeps verification and sessions intact when only the profile name changes', function () {
    $user = User::factory()->withTwoFactor()->create(['email' => 'member@example.org']);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id, 'auth.password_confirmed_at' => time()]);

    $this->patch(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'Member@example.org'])
        ->assertRedirectToRoute('admin.profile.edit')->assertSessionHasNoErrors();

    $updated = $user->fresh();
    expect($updated->name)->toBe('New Name')
        ->and($updated->email)->toBe('member@example.org')
        ->and($updated->email_verified_at)->toEqual($user->email_verified_at)
        ->and($updated->session_version)->toBe($user->session_version);
    $this->assertDatabaseMissing('authentication_audits', ['event' => 'email-changed']);
    Notification::assertNothingSent();
});

it('revokes verification on email change and only verifies the new address', function () {
    $user = User::factory()->withTwoFactor()->create();
    $old = signedVerification($user);
    $data = ['name' => $user->name, 'email' => 'new@example.org'];
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
    $this->withSession(['auth.password_confirmed_at' => 0])->patchJson(route('admin.profile.update'), $data)->assertStatus(423);
    $this->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.profile.update'), $data)->assertRedirectToRoute('verification.notice');
    auth()->forgetGuards();
    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get($old)->assertForbidden();
    $this->get(signedVerification($user))->assertRedirectToRoute('home');
    $this->assertDatabaseHas('authentication_audits', ['event' => 'email-changed', 'actor_id' => $user->id]);
});
