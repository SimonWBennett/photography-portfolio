<?php

namespace App\Http\Requests\Admin\General;

use App\Concerns\ValidatesMenuTarget;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuItemRequest extends FormRequest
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
        $requiredForEdit = $this->routeIs('admin.navigation.update') ? 'required' : 'sometimes';
        $requiredForStatus = $this->routeIs('admin.navigation.updateStatus') ? 'required' : 'sometimes';

        return [
            'text' => [$requiredForEdit, 'string', 'max:255'],
            ...($this->routeIs('admin.navigation.update') ? $this->targetRules() : []),
            'position' => 'integer',
            'is_active' => [$requiredForStatus, 'boolean'],
        ];
    }
}
