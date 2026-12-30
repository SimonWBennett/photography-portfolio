<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

const SCREENING_RANGE = 'https://api.pwnedpasswords.com/range/';
const SCREENING_PASSWORD = 'Sample-Password-942!';
const SCREENING_UNAVAILABLE = 'Password screening is temporarily unavailable. Please try again later.';

beforeEach(function () {
    $this->app['env'] = 'production';
    $this->withSession(['_token' => 'screening-test-csrf'])
        ->withHeader('X-CSRF-TOKEN', 'screening-test-csrf');
    Http::preventStrayRequests();
});

it('creates an account when the padded range does not show a compromise', function () {
    Notification::fake();
    $hash = strtoupper(sha1(SCREENING_PASSWORD));
    Http::fake([
        SCREENING_RANGE.substr($hash, 0, 5) => function (Request $request, array $options) use ($hash) {
            expect($options['timeout'])->toBe(5)
                ->and($options['connect_timeout'])->toBe(5)
                ->and($options['allow_redirects'])->toBeFalse()
                ->and($request->method())->toBe('GET')
                ->and($request->body())->toBe('')
                ->and($request->hasHeader('Add-Padding', 'true'))->toBeTrue();

            return Http::response(str_repeat('A', 35).":1\r\n".substr($hash, 5).":0\r\n");
        },
    ]);

    $this->actingAsAdmin()->post(route('admin.users.store'), [
        'name' => 'New User', 'email' => 'new@example.test',
        'password' => SCREENING_PASSWORD, 'password_confirmation' => SCREENING_PASSWORD,
    ])->assertRedirectToRoute('admin.users.create');

    expect(Hash::check(SCREENING_PASSWORD, User::whereEmail('new@example.test')->sole()->password))->toBeTrue();
    Http::assertSentCount(1);
});

it('rejects a compromised password before creating an account', function () {
    Notification::fake();
    $hash = strtoupper(sha1(SCREENING_PASSWORD));
    Http::fake([SCREENING_RANGE.substr($hash, 0, 5) => Http::response(substr($hash, 5).':12')]);

    $this->actingAsAdmin()->postJson(route('admin.users.store'), [
        'name' => 'New User', 'email' => 'new@example.test',
        'password' => SCREENING_PASSWORD, 'password_confirmation' => SCREENING_PASSWORD,
    ])->assertUnprocessable()->assertInvalid(['password' => 'The given password has appeared in a data leak.']);

    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseEmpty('authentication_audits');
    Notification::assertNothingSent();
    Http::assertSentCount(1);
});

it('rejects invalid local passwords without screening them', function (string $password, string $confirmation, string $message) {
    $this->actingAsAdmin()->postJson(route('admin.users.store'), [
        'name' => 'New User', 'email' => 'new@example.test',
        'password' => $password, 'password_confirmation' => $confirmation,
    ])->assertUnprocessable()->assertInvalid(['password' => $message]);

    $this->assertDatabaseCount('users', 1);
    Http::assertNothingSent();
})->with([
    'minimum length' => ['Short-12!', 'Short-12!', 'at least 12 characters'],
    'mixed case' => ['lowercase-123!', 'lowercase-123!', 'uppercase and one lowercase'],
    'letters' => ['123456789012!', '123456789012!', 'at least one letter'],
    'numbers' => ['LongPassword!', 'LongPassword!', 'at least one number'],
    'symbols' => ['LongPassword123', 'LongPassword123', 'at least one symbol'],
    'confirmation' => [SCREENING_PASSWORD, 'different', 'confirmation does not match'],
]);

it('preserves credentials and sessions on password screening failure', function (int $status, string $body, ?string $transportError) {
    config(['services.pwned_passwords.timeout' => 2]);
    $attempts = 0;
    $hash = strtoupper(sha1(SCREENING_PASSWORD));
    $prefix = substr($hash, 0, 5);
    $suffix = substr($hash, 5);
    $internalDetails = "internal screening diagnostic $prefix $suffix";
    $logs = [];
    Log::listen(function (MessageLogged $entry) use (&$logs): void {
        $logs[] = [$entry->message, $entry->context];
    });
    Http::fake([
        SCREENING_RANGE.$prefix => function (Request $request, array $options) use (&$attempts, $status, $body, $transportError, $internalDetails) {
            $attempts++;
            expect($options['timeout'])->toBe(2)->and($options['connect_timeout'])->toBe(2);

            if ($transportError !== null) {
                return Http::failedConnection("$transportError $internalDetails")($request);
            }

            return Http::response(str_replace('{details}', $internalDetails, $body), $status);
        },
    ]);
    $this->actingAsAdmin();
    $user = auth()->user();
    $token = Password::createToken($user);
    $this->withSession(['auth.password_confirmed_at' => time()])
        ->putJson(route('admin.user-password.update'), [
            'current_password' => 'password',
            'password' => SCREENING_PASSWORD, 'password_confirmation' => SCREENING_PASSWORD,
        ])->assertUnprocessable()->assertInvalid(['password' => SCREENING_UNAVAILABLE])
        ->assertDontSee($internalDetails);

    $unchanged = $user->fresh();
    expect($attempts)->toBe(1)
        ->and($unchanged->password)->toBe($user->password)
        ->and($unchanged->session_version)->toBe($user->session_version)
        ->and($unchanged->remember_token)->toBe($user->remember_token)
        ->and(Password::tokenExists($user, $token))->toBeTrue()
        ->and(serialize($logs))->not->toContain(SCREENING_PASSWORD, $user->password, $token, $prefix, $suffix, $internalDetails);
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseEmpty('authentication_audits');
})->with([
    'connection failure' => [0, '', 'cURL error 6'],
    'request timeout' => [0, '', 'cURL error 28'],
    'rate limited' => [429, '{details}', null],
    'server error' => [503, '{details}', null],
    'redirect' => [302, '', null],
    'unexpected successful status' => [206, str_repeat('A', 35).':1', null],
    'empty range' => [200, '', null],
    'unexpected response' => [200, '<html>{details}</html>', null],
    'invalid count among valid rows' => [200, str_repeat('A', 35).":1\n".str_repeat('B', 35).':invalid', null],
    'duplicate suffix' => [200, str_repeat('A', 35).":0\n".str_repeat('A', 35).':1', null],
]);

it('lets a user retry a failed reset with the original token', function () {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    $token = Password::createToken($user);
    $logs = [];
    Log::listen(function (MessageLogged $entry) use (&$logs): void {
        $logs[] = [$entry->message, $entry->context];
    });
    Http::fakeSequence(SCREENING_RANGE.'*')->push('provider error body', 503)->push(str_repeat('A', 35).':1');
    $payload = [
        'email' => $user->email, 'token' => $token,
        'password' => SCREENING_PASSWORD, 'password_confirmation' => SCREENING_PASSWORD,
    ];

    $this->from('/reset-password')->post(route('password.update'), $payload)
        ->assertRedirect('/reset-password')->assertInvalid(['password' => SCREENING_UNAVAILABLE])
        ->assertSessionMissing('_old_input.token')->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation');

    expect($user->fresh()->password)->toBe($user->password)
        ->and($user->fresh()->session_version)->toBe($user->session_version)
        ->and(Password::tokenExists($user, $token))->toBeTrue()
        ->and(serialize($logs))->not->toContain($token, SCREENING_PASSWORD, 'provider error body');
    $this->assertDatabaseEmpty('authentication_audits');
    Http::assertSentCount(1);

    $this->postJson(route('password.update'), $payload)->assertSuccessful();

    expect(Hash::check(SCREENING_PASSWORD, $user->fresh()->password))->toBeTrue()
        ->and(Password::tokenExists($user, $token))->toBeFalse();
    $this->assertDatabaseHas('authentication_audits', ['event' => 'password-reset']);
    Http::assertSentCount(2);
});

it('changes a password that passes screening', function () {
    Http::fake([SCREENING_RANGE.'*' => Http::response(str_repeat('A', 35).':1')]);
    $this->actingAsAdmin();
    $user = auth()->user();

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->put(route('admin.user-password.update'), [
            'current_password' => 'password',
            'password' => SCREENING_PASSWORD, 'password_confirmation' => SCREENING_PASSWORD,
        ])->assertRedirectToRoute('login');

    expect(Hash::check(SCREENING_PASSWORD, $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->session_version)->toBe($user->session_version + 1);
    $this->assertDatabaseHas('authentication_audits', ['event' => 'password-changed']);
    Http::assertSentCount(1);
});
