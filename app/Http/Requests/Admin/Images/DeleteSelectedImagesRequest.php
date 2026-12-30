<?php

namespace App\Http\Requests\Admin\Images;

use App\Support\CollectionLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class DeleteSelectedImagesRequest extends FormRequest
{
    /** @return array<string, list<string|Exists>> */
    public function rules(): array
    {
        $limit = CollectionLimits::get('bulk_image_deletion', 100);
        $slugs = $this->input('slugs');
        $rules = ['slugs' => ['required', 'array', 'list', 'min:1', 'max:'.$limit]];

        if (! is_array($slugs) || count($slugs) > $limit) {
            return $rules;
        }

        return [
            ...$rules,
            'slugs.*' => ['bail', 'required', 'string', 'max:255', 'distinct:strict', Rule::exists('images', 'slug')->withoutTrashed()],
        ];
    }
}
