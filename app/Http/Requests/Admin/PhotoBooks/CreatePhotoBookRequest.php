<?php

namespace App\Http\Requests\Admin\PhotoBooks;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreatePhotoBookRequest extends PhotoBookRequest
{
    /** @return array{title: string, description: string, image_ids: list<int>, cover_image_id: int|null, slug: string} */
    public function photoBookData(): array
    {
        return [
            ...parent::photoBookData(),
            'slug' => $this->safe()->string('slug')->toString(),
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $title = $this->input('title');
        $slug = is_string($title) ? Str::slug($title, dictionary: ['@' => 'at', '&' => 'and']) : '';

        $this->merge(['slug' => rtrim(Str::substr($slug, 0, 255), '-')]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'slug' => ['bail', 'required', 'string', 'max:255', Rule::unique('photo_books', 'slug')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.required' => 'Enter a title that can be used to generate a slug.',
            'slug.unique' => 'A photo book already uses the slug generated from this title.',
        ];
    }
}
