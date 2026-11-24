<?php

namespace App\Http\Requests\Admin\General;

use App\Enums\MenuLocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateMenuItemRequest extends FormRequest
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
        $href = $this->input('href');

        if (! is_string($href)) {
            return;
        }

        $href = preg_replace('/\s+/u', '-', Str::trim($href));

        if ($href === null || $href === '') {
            return;
        }

        $this->merge(['href' => Str::start(Str::lower($href), '/')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $menuName = $this->input('menu_name');
        $location = $this->input('location');

        return [
            'menu_name' => 'required|string|max:255',
            'location' => ['bail', 'required', 'string', Rule::enum(MenuLocation::class)],
            'text' => 'required|string|max:255',
            'href' => ['bail', 'required', 'string', 'max:255', 'lowercase', 'regex:~\A/\S*\z~u'],
            'position' => 'required|integer|between:0,65535',
            'parent_id' => [
                'bail',
                'integer',
                'min:0',
                Rule::when(
                    ! in_array($this->input('parent_id'), [null, 0, '0'], true),
                    Rule::exists('menu_items', 'id')
                        ->where('parent_id', 0)
                        ->where('menu_name', is_string($menuName) ? $menuName : '')
                        ->where('location', is_string($location) ? $location : ''),
                ),
            ],
        ];
    }
}
