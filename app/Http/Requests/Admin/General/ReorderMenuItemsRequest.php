<?php

namespace App\Http\Requests\Admin\General;

use Illuminate\Foundation\Http\FormRequest;

class ReorderMenuItemsRequest extends FormRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'items' => 'required|array|list|max:65535',
            'items.*' => 'required|array:id,position',
            'items.*.id' => 'required|integer:strict|min:1|distinct',
            'items.*.position' => 'required|integer:strict|min:1|max:65535|distinct',
        ];
    }
}
