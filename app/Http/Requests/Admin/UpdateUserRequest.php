<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ProfileValidationRules;
use App\Data\UserUpdateData;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

#[FailOnUnknownFields]
class UpdateUserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    /** @return array<string,array<mixed>> */
    public function rules(): array
    {
        return ['name' => $this->nameRules(), 'email' => ['missing'], 'password' => ['missing'], 'permissions' => ['missing']];
    }

    public function userData(): UserUpdateData
    {
        return new UserUpdateData($this->validated('name'));
    }
}
