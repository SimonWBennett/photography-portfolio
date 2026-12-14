<?php

namespace App\Http\Requests\Admin\Images;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class DeleteSelectedImagesRequest extends FormRequest
{
    /** @return array<string, list<string|Exists>> */
    public function rules(): array
    {
        return [
            'slugs' => ['required', 'array', 'list', 'min:1'],
            'slugs.*' => ['bail', 'required', 'string', 'max:255', 'distinct:strict', Rule::exists('images', 'slug')->withoutTrashed()],
        ];
    }
}
