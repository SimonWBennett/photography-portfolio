<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

it('rejects a reset when the email or token changed before locking the account', function (bool $changedEmail) {
    $user = User::factory()->create();
    $password = $user->password;
    $token = Password::createToken($user);
    if ($changedEmail) {
        User::whereKey($user)->update(['email' => 'new@example.test']);
    }
    $current = $user->fresh();
    $validToken = Password::createToken($current);

    expect(fn () => app(ResetUserPassword::class)->reset($user, [
        'token' => $changedEmail ? $validToken : $token,
        'password' => 'new-test-password',
        'password_confirmation' => 'new-test-password',
    ]))->toThrow(function (ValidationException $exception) {
        expect($exception->errors())->toBe(['email' => [__('passwords.token')]]);
    });

    expect($user->refresh()->password)->toBe($password)
        ->and($user->session_version)->toBe(0)
        ->and(Password::tokenExists($current, $validToken))->toBeTrue();
    $this->assertDatabaseEmpty('authentication_audits');
})->with(['changed email' => true, 'replaced token' => false]);
