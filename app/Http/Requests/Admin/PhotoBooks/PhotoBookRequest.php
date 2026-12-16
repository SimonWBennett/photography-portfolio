<?php

namespace App\Http\Requests\Admin\PhotoBooks;

use App\Models\PhotoBook;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class PhotoBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()->can('images.read')) {
            return true;
        }
        $book = $this->route('photoBook');
        if (! $book instanceof PhotoBook) {
            return $this->input('image_slugs') === [] && $this->input('cover_image_slug') === null;
        }

        $selected = $book->images()->pluck('images.slug', 'images.id')->all();

        return $this->input('image_slugs') === array_values($selected)
            && $this->input('cover_image_slug') === ($selected[$book->cover_image_id] ?? null);
    }

    /** @return array{title: string, description: string, image_slugs: list<string>, cover_image_slug: string|null, published?: bool} */
    public function photoBookData(): array
    {
        $input = $this->safe();

        return [
            'title' => $input->string('title')->toString(),
            'description' => $input->string('description')->toString(),
            ...($input->has('published') ? ['published' => $input->boolean('published')] : []),
            'image_slugs' => array_values(array_filter($input->array('image_slugs'), is_string(...))),
            'cover_image_slug' => $input->filled('cover_image_slug') ? $input->string('cover_image_slug')->toString() : null,
        ];
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'published' => ['sometimes', 'required', 'boolean'],
            'image_slugs' => ['present', 'array', 'list'],
            'image_slugs.*' => [
                'bail',
                'required',
                'string',
                'max:255',
                'distinct:strict',
                Rule::exists('images', 'slug')->withoutTrashed(),
            ],
            'cover_image_slug' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $data = $validator->validated();
                $coverImageSlug = $data['cover_image_slug'] ?? null;

                if ($coverImageSlug !== null && ! in_array($coverImageSlug, $data['image_slugs'], true)) {
                    $validator->errors()->add('cover_image_slug', 'The cover image must be one of the selected images.');
                }
            },
        ];
    }
}
