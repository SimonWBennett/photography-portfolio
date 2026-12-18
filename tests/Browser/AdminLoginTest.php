<?php

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use PragmaRX\Google2FA\Google2FA;

it('enrols an administrator and adds a user from the admin menu', function () {
    $user = User::factory()->administrator()->create();
    $this->artisan('app:build-admin-menu')->assertSuccessful();

    $page = visit('/admin')
        ->inDarkMode()
        ->assertDontSee('Sign up')
        ->assertScript('function() { window.violations = []; document.addEventListener("securitypolicyviolation", e => window.violations.push(e.effectiveDirective)); return true; }')
        ->type('#email', $user->email)
        ->type('#password', 'password')
        ->click('[data-test="login-button"]')
        ->click('Enable 2FA')
        ->assertPresent('[role="dialog"] input[readonly]')
        ->assertVisible('[aria-label="Authenticator QR code"] svg')
        ->assertScript('history.state.page instanceof ArrayBuffer', true)
        ->assertScript('function() { window.setupKey = sessionStorage.getItem("historyKey"); return Boolean(window.setupKey); }', true)
        ->assertScript('getComputedStyle(document.querySelector(\'[aria-label="Authenticator QR code"]\')).filter', 'none')
        ->assertScript('getComputedStyle(document.querySelector(\'[aria-label="Authenticator QR code"]\')).backgroundColor', 'rgb(255, 255, 255)');

    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
    $page->click('Continue')
        ->fill('#otp', $code)
        ->click('Confirm')
        ->click('Continue to admin')
        ->click('Add user')
        ->type('#name', 'New Admin')
        ->type('#email', 'new@example.com')
        ->type('#password', 'long-test-password')
        ->type('#password_confirmation', 'long-test-password')
        ->click('[data-test="add-user-button"]')
        ->assertSee('User added.')
        ->assertScript('window.violations.length', 0)
        ->click('Log out')
        ->assertScript('Boolean(sessionStorage.getItem("historyKey")) && window.setupKey !== sessionStorage.getItem("historyKey")', true)
        ->back()->assertPresent('#email')->assertDontSee('User added.')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
});

it('returns to a protected page after completing the login challenge', function () {
    $authenticator = app(Google2FA::class);
    $secret = $authenticator->generateSecretKey();
    $user = User::factory()->administrator()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

    visit('/admin/users/create')
        ->type('#email', $user->email)
        ->type('#password', 'password')
        ->click('[data-test="login-button"]')
        ->assertSee('Authentication code')
        ->fill('input[name="code"]', $authenticator->getCurrentOtp($secret))
        ->click('Continue')
        ->assertVisible('[data-test="add-user-button"]')
        ->assertNoJavaScriptErrors();
});

it('saves named grants from the permission screen', function () {
    $this->actingAsAdmin();
    $member = User::factory()->create();
    visit(route('admin.permissions.show', $member, absolute: false))
        ->select('#images', 'read')->select('#blog-posts', 'full')
        ->click('Save permissions')->assertSee('Permissions updated.')->assertNoJavaScriptErrors();
    expect($member->fresh()->permissions->hex())->toBe('4C');
});

it('shows readers their posts without mutation controls', function () {
    $user = User::factory()->withTwoFactor()->create(['permissions' => '04']);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id]);
    $this->artisan('app:build-admin-menu')->assertSuccessful();
    $post = BlogPost::factory()->create(['title' => 'Lake at dawn', 'summary' => 'A quiet morning.']);
    visit('/admin/blog-posts')->assertSee($post->title)->assertDontSee('Edit')->assertDontSee('Delete')
        ->assertDontSee('Create Blog Post')->assertDontSee('Navigation')->click('View')->assertSee('Markdown')->assertNoJavaScriptErrors();
});

it('suspends and reactivates a member from the account screen', function () {
    $this->actingAsAdmin();
    $user = User::factory()->create();
    visit(route('admin.users.show', $user, absolute: false))
        ->click('Suspend account')->assertSee('Account suspended.')->assertSee('Reactivate account')
        ->click('Reactivate account')->assertSee('Account reactivated.')->assertSee('Suspend account')
        ->assertNoJavaScriptErrors();
    expect($user->fresh()->suspended)->toBeFalse();
    $this->assertDatabaseCount('permission_audits', 2);
});

it('lets a manager confirm session revocation', function () {
    $user = User::factory()->create();
    $this->actingAsAdmin()->withSession(['auth.password_confirmed_at' => time()]);
    visit(route('admin.users.show', $user, absolute: false))->click('Revoke all sessions')
        ->click('Cancel')->click('Revoke all sessions')->click('Confirm revocation')
        ->assertSee('All sessions revoked.')->assertNoJavaScriptErrors();
    expect($user->fresh()->session_version)->toBe(1);
});

it('shows no account actions to a read-only manager', function () {
    $user = User::factory()->create();
    $reader = User::factory()->withTwoFactor()->create(['permissions' => '01']);
    $this->actingAs($reader)->withSession(['auth.two_factor_user' => $reader->id]);
    visit(route('admin.users.show', $user, absolute: false))->assertSee($user->name)
        ->assertDontSee('Revoke all sessions')->assertDontSee('Suspend account')->assertDontSee('Save name')->assertNoJavaScriptErrors();
});

it('ends the current session from security settings', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id, 'auth.password_confirmed_at' => time()]);
    visit('/admin/settings/security')->assertSee('Email verified')->click('Revoke all sessions')->click('Confirm revocation')->assertSee('All sessions revoked. Sign in again.')->assertNoJavaScriptErrors();
    expect($user->fresh()->session_version)->toBe(1);
});

it('hides partial two-factor setup data when a request fails', function (string $endpoint, string $message) {
    $user = User::factory()->administrator()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    Route::getRoutes()->getByName($endpoint)->uses(fn () => response()->json([], 503));

    visit('/two-factor-setup')->click('Enable 2FA')->assertSee($message)
        ->assertMissing('[aria-label="Authenticator QR code"]')->assertMissing('[role="dialog"] input[readonly]')
        ->assertNoJavaScriptErrors();

    expect($user->fresh()->two_factor_confirmed_at)->toBeNull();
})->with([
    ['two-factor.qr-code', 'Failed to fetch QR code'],
    ['two-factor.secret-key', 'Failed to fetch a setup key'],
]);

it('shows the recovery code request failure without offering regeneration', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id, 'auth.password_confirmed_at' => time()]);
    Route::getRoutes()->getByName('two-factor.recovery-codes')->uses(fn () => response()->json([], 503));

    visit('/admin/settings/security')->click('View recovery codes')->assertSee('Failed to fetch recovery codes')
        ->assertDontSee('recovery-code-1')->assertDontSee('Regenerate codes')->assertNoJavaScriptErrors();

    expect($user->fresh()->two_factor_recovery_codes)->toBe($user->two_factor_recovery_codes);
});

it('keeps the setup key available for manual entry when clipboard access fails', function () {
    $user = User::factory()->administrator()->create();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    visit('/two-factor-setup')->click('Enable 2FA')->assertVisible('[role="dialog"] input[readonly]')
        ->assertScript('function() {
            Object.defineProperty(navigator, "clipboard", {value: {writeText: async () => {
                window.copyAttempted = true;
                throw new Error("Access denied");
            }}});
            return true;
        }')
        ->click('[role="dialog"] input[readonly] + button')->assertScript('window.copyAttempted', true)
        ->assertVisible('[role="dialog"] input[readonly] + button .lucide-copy')
        ->assertScript('document.querySelector("input[readonly]").value.length > 0', true)
        ->assertNoJavaScriptErrors();
});

it('leaves an http-prefixed relative link inactive when it cannot be parsed as an absolute URL', function () {
    $this->actingAsAdmin()->withSession(['auth.password_confirmed_at' => time()]);
    Cache::forever(config('site-settings.adminMenuCacheKey'), [
        ['key' => 'old', 'text' => 'Old link', 'href' => 'http-archive', 'ability' => 'images.read'],
        ['key' => 'photos', 'text' => 'Photos', 'href' => '/admin/photos', 'ability' => 'images.read'],
    ]);

    visit('/admin/photos')->assertSee('Old link')
        ->assertScript('document.querySelector("aside a").hasAttribute("aria-current")', false)
        ->assertAttribute('aside a[href="/admin/photos"]', 'aria-current', 'page')
        ->assertNoJavaScriptErrors();
});
