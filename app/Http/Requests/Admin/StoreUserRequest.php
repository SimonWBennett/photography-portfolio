<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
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

    /** @return array{name: string, email: string, password: string} */
    public function userData(): array
    {
        $input = $this->safe();

        return [
            'name' => $input->string('name')->toString(),
            'email' => $input->string('email')->toString(),
            'password' => $input->string('password')->toString(),
        ];
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ];
    }
}
