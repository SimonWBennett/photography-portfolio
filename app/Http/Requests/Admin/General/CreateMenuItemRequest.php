<?php

namespace App\Http\Requests\Admin\General;

use App\Concerns\ValidatesMenuTarget;
use App\Enums\MenuLocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateMenuItemRequest extends FormRequest
{
    use ValidatesMenuTarget;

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
        $menuName = $this->input('menu_name');
        $location = $this->input('location');

        return [
            'menu_name' => 'required|string|max:255',
            'location' => ['bail', 'required', 'string', Rule::enum(MenuLocation::class)],
            'text' => 'required|string|max:255',
            ...$this->targetRules(),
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
