<?php

use App\Models\BlogPost;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

it('enrols an administrator and adds a user from the admin menu', function () {
    $user = User::factory()->administrator()->create();
    $this->artisan('app:build-admin-menu')->assertSuccessful();

    $page = visit('/admin')
        ->inDarkMode()
        ->assertDontSee('Sign up')
        ->type('#email', $user->email)
        ->type('#password', 'password')
        ->click('[data-test="login-button"]')
        ->click('Enable 2FA')
        ->assertPresent('[role="dialog"] input[readonly]')
        ->assertVisible('[aria-label="Authenticator QR code"] svg')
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
        ->click('Log out')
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
    $post = BlogPost::factory()->create(['title' => 'Lake at dawn']);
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
