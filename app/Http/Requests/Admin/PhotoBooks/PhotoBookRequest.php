<?php

namespace App\Http\Requests\Admin\PhotoBooks;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class PhotoBookRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $normalizeId = static function (mixed $id): mixed {
            if (! is_string($id)) {
                return $id;
            }

            $integer = filter_var($id, FILTER_VALIDATE_INT);

            return $integer === false ? $id : $integer;
        };

        $imageIds = $this->input('image_ids');

        if (is_array($imageIds)) {
            $this->merge(['image_ids' => array_map($normalizeId, $imageIds)]);
        }

        $this->merge(['cover_image_id' => $normalizeId($this->input('cover_image_id'))]);
    }

    /** @return array{title: string, description: string, image_ids: list<int>, cover_image_id: int|null} */
    public function photoBookData(): array
    {
        $input = $this->safe();

        return [
            'title' => $input->string('title')->toString(),
            'description' => $input->string('description')->toString(),
            'image_ids' => array_values(array_map(intval(...), $input->array('image_ids'))),
            'cover_image_id' => $input->filled('cover_image_id') ? $input->integer('cover_image_id') : null,
        ];
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'image_ids' => ['present', 'array', 'list'],
            'image_ids.*' => [
                'bail',
                'required',
                'integer:strict',
                'distinct:strict',
                Rule::exists('images', 'id')->withoutTrashed(),
            ],
            'cover_image_id' => ['nullable', 'integer:strict'],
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
                $coverImageId = $data['cover_image_id'] ?? null;

                if ($coverImageId !== null && ! in_array($coverImageId, $data['image_ids'])) {
                    $validator->errors()->add('cover_image_id', 'The cover image must be one of the selected images.');
                }
            },
        ];
    }
}
