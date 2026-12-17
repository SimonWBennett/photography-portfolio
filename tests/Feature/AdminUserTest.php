<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('creates the first administrator only when there are no accounts', function () {
    $this->artisan('app:create-first-admin')
        ->expectsQuestion('Name', 'First Admin')
        ->expectsQuestion('Email', 'Admin@example.com')
        ->expectsQuestion('Password', 'long-test-password')
        ->expectsQuestion('Confirm password', 'long-test-password')
        ->assertSuccessful();

    expect(User::sole()->email)->toBe('admin@example.com')->and(User::sole()->permissions->hex())->toBe('CFFF');
    $this->artisan('app:create-first-admin')->assertFailed();
});

it('adds an account without replacing the signed-in administrator', function () {
    $this->withoutVite()->actingAsAdmin();
    $admin = auth()->user();

    $this->get(route('admin.users.create'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/users/create'));

    $this->post(route('admin.users.store'), [
        'name' => 'New Admin',
        'email' => 'New@example.com',
        'password' => 'long-test-password',
        'password_confirmation' => 'long-test-password',
        'two_factor_confirmed_at' => now(),
    ])->assertRedirectToRoute('admin.users.create');

    $newUser = User::whereEmail('new@example.com')->sole();
    expect($newUser->name)->toBe('New Admin')
        ->and(Hash::check('long-test-password', $newUser->password))->toBeTrue()
        ->and($newUser->two_factor_confirmed_at)->toBeNull()->and($newUser->permissions->hex())->toBe('00');
    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.home'))->assertOk();
});

it('rejects duplicate emails and unconfirmed passwords', function () {
    $this->actingAsAdmin()->post(route('admin.users.store'), [
        'name' => 'Another Admin',
        'email' => strtoupper(auth()->user()->email),
        'password' => 'long-test-password',
    ])->assertInvalid(['email', 'password']);

    $this->assertDatabaseCount('users', 1);
});
