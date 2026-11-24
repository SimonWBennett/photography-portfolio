<?php

namespace App\Http\Requests\Admin\PhotoBooks;

use Illuminate\Foundation\Http\FormRequest;

class EditPhotoBookRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return ['slug' => $this->route('slug')];
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['slug' => ['required', 'string']];
    }
}
