<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Data\NewUserData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return $this->createValidated(new NewUserData($input['name'], $input['email'], $input['password']));
    }

    public function createValidated(NewUserData $input): User
    {
        $user = User::create(['name' => $input->name, 'email' => $input->email, 'password' => $input->password]);
        DB::afterCommit(fn () => $user->sendEmailVerificationNotification());

        return $user;
    }
}
