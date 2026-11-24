<?php

namespace App\Http\Requests\Admin\Images;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreImageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpg,jpeg', 'max:25600'],
            'title' => ['required', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string'],
            'caption' => ['nullable', 'string'],
        ];
    }
}
