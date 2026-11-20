<?php

namespace App\Http\Requests\Admin;

class UpdateImageRequest extends StoreImageRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg', 'max:25600'],
        ];
    }
}
