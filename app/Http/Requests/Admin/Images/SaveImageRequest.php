<?php

namespace App\Http\Requests\Admin\Images;

use App\Models\Image;
use App\Support\TitleSlug;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveImageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        $this->merge(['slug' => is_string($title) ? TitleSlug::from($title) : '']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $image = $this->route('image');
        $uniqueSlug = Rule::unique('images', 'slug');
        if ($image instanceof Image) {
            $uniqueSlug->ignore($image);
        }

        return [
            'image' => [$image instanceof Image ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg', 'max:25600'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['bail', 'required', 'string', 'max:255', $uniqueSlug],
            'alt_text' => ['nullable', 'string'],
            'caption' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.required' => 'Enter a title that can be used to generate a slug.',
            'slug.unique' => 'An image already uses the slug generated from this title.',
        ];
    }
}
