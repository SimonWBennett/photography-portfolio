<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Data\NewUserData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreUserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    public function userData(): NewUserData
    {
        $input = $this->safe();

        return new NewUserData((string) $input->string('name'), (string) $input->string('email'), (string) $input->string('password'));
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'permissions' => ['missing'],
            'password' => $this->passwordRules(),
        ];
    }
}
