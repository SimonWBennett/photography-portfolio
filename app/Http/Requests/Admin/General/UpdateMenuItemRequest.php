<?php

namespace App\Http\Requests\Admin\General;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateMenuItemRequest extends FormRequest
{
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
        $requiredForEdit = $this->routeIs('admin.navigation.update') ? 'required' : 'sometimes';
        $requiredForStatus = $this->routeIs('admin.navigation.updateStatus') ? 'required' : 'sometimes';

        return [
            'text' => [$requiredForEdit, 'string', 'max:255'],
            'href' => ['bail', $requiredForEdit, 'string', 'max:255', 'lowercase', 'regex:~\A/\S*\z~u'],
            'position' => 'integer',
            'is_active' => [$requiredForStatus, 'boolean'],
        ];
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
}
