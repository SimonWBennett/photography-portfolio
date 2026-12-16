<?php

namespace App\Actions\Fortify;

use App\Actions\Users\RecordAuthenticationAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private RevokeSessionsAction $revoke, private RecordAuthenticationAction $audit) {}

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($target->email !== $user->email || ! Password::tokenExists($target, $input['token'])) {
                throw ValidationException::withMessages(['email' => __('passwords.token')]);
            }
            $target->password = $input['password'];
            Password::deleteToken($target);
            $this->revoke->invalidateLocked($target);
            $this->audit->handle('password-reset', $target);
            $user->setRawAttributes($target->getAttributes(), true);
        }, 3);
    }
}
