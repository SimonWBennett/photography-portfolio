<?php

namespace App\Http\Requests\Admin;

use App\Data\PermissionBitmap;
use App\Enums\AccessLevel;
use App\Enums\PermissionArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignPermissions', $this->route('user'));
    }

    /** @return array<string,array<mixed>> */
    public function rules(): array
    {
        $areas = implode(',', array_keys(PermissionArea::active()));

        return [
            'permissions' => ['required', 'array:'.$areas, 'required_array_keys:'.$areas],
            'permissions.*' => ['required', 'string', Rule::in(array_map(fn (AccessLevel $level): string => $level->key(), AccessLevel::cases()))],
        ];
    }

    public function assignments(): PermissionBitmap
    {
        return PermissionBitmap::fromAssignments($this->validated('permissions'));
    }
}
