<?php

namespace App\Http\Requests\Admin\PhotoBooks;

use App\Support\TitleSlug;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CreatePhotoBookRequest extends PhotoBookRequest
{
    /** @return array{title: string, description: string, image_slugs: list<string>, cover_image_slug: string|null, slug: string, published?: bool} */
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
        $this->merge(['slug' => is_string($title) ? TitleSlug::from($title) : '']);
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
