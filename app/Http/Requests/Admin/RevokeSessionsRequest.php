<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

#[FailOnUnknownFields]
class RevokeSessionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('revokeSessions', $this->route('user'));
    }

    /** @return array<string, never> */
    public function rules(): array
    {
        return [];
    }
}
