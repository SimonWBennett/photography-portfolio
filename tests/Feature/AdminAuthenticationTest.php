<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->withoutVite();
});

it('keeps the portfolio public and removes public registration and passkey login', function () {
    $this->get('/')->assertOk();
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->component('auth/login'));
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
    $this->post('/passkeys/login')->assertNotFound();
    $this->assertDatabaseEmpty('users');
});

it('requires authentication for every admin route including writes', function () {
    foreach (app('router')->getRoutes() as $route) {
        if (! $route->named('admin.*')) {
            continue;
        }

        $uri = preg_replace('/\{[^}]+\}/', '1', str_replace('{variant}', 'original', $route->uri()));
        foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
            $this->json($method, '/'.$uri)->assertUnauthorized();
        }
    }

    $this->get('/admin')->assertRedirectToRoute('login');
});

it('requires a confirmed authenticator before granting first-time admin access', function () {
    $user = User::factory()->administrator()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('admin.home');
    $this->get('/admin')->assertRedirectToRoute('two-factor.setup');
    $this->get(route('two-factor.setup'))->assertInertia(fn (Assert $page) => $page
        ->component('auth/two-factor-setup')->where('twoFactorEnabled', false));
    $this->postJson(route('two-factor.enable'))->assertSuccessful();
    $secret = $this->getJson(route('two-factor.secret-key'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('secretKey');
    $this->getJson(route('two-factor.qr-code'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Content-Type', 'application/json')->assertJsonStructure(['svg']);
    $this->postJson(route('two-factor.confirm'), ['code' => 'invalid'])->assertInvalid('code');
    $this->postJson(route('admin.users.store'))->assertForbidden();
    $this->getJson(route('admin.profile.edit'))->assertForbidden();
    $this->deleteJson('/admin/photos/missing')->assertForbidden();

    $this->postJson(route('two-factor.confirm'), [
        'code' => app(Google2FA::class)->getCurrentOtp($secret),
    ])->assertSuccessful();

    $this->get('/admin')->assertOk();
    $this->getJson(route('two-factor.recovery-codes'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonCount(8);
    $this->deleteJson(route('two-factor.disable'))->assertForbidden();
    $this->postJson(route('two-factor.enable'), ['force' => true])->assertForbidden();
    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

it('requires a valid second factor and returns to the requested admin page', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create([
        'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
    ]);

    $this->get('/admin/users/create')->assertRedirectToRoute('login');
    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertInvalid('email');
    $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])
        ->assertRedirectToRoute('two-factor.login')->assertSessionHas('login.remember', false);
    $this->get(route('two-factor.login'))->assertInertia(fn (Assert $page) => $page->component('auth/two-factor-challenge'));
    $this->postJson(route('two-factor.login.store'), ['code' => 'invalid'])->assertInvalid('code');
    $this->assertGuest();
    $this->postJson('/admin/users')->assertUnauthorized();

    $this->post(route('two-factor.login.store'), [
        'code' => app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret)),
    ])->assertRedirectToRoute('admin.users.create');
    $this->assertAuthenticatedAs($user);
    $this->get('/admin/users/create')->assertOk();
    $this->post('/logout')->assertSessionMissing('auth.two_factor_user');
    $this->get('/admin')->assertRedirectToRoute('login');
});

it('accepts a single-use recovery code during login', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
        ->assertRedirectToRoute('admin.home');

    $this->get('/admin')->assertOk();
    expect($user->fresh()->recoveryCodes())->not->toContain('recovery-code-1');
});

it('requires a fresh login for an enrolled account without a verified session', function () {
    $this->actingAs(User::factory()->administrator()->withTwoFactor()->create())
        ->get('/admin')->assertRedirectToRoute('login');
    $this->assertGuest();
});
