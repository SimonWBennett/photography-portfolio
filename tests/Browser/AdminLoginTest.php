<?php

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

it('enrols an administrator and adds a user from the admin menu', function () {
    $user = User::factory()->create();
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
    $user = User::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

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
