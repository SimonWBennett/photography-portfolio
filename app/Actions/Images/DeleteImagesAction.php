<?php

namespace App\Actions\Images;

use App\Models\Image;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteImagesAction
{
    public function deleteImage(Image $image): void
    {
        $image->delete();
    }

    /**
     * @param  list<string>  $slugs
     */
    public function deleteSelectedImages(array $slugs): void
    {
        DB::transaction(function () use ($slugs): void {
            $ids = Image::query()->whereIn('slug', $slugs)->orderBy('id')->lockForUpdate()->pluck('id');
            if ($ids->count() !== count($slugs)) {
                throw ValidationException::withMessages(['slugs' => 'One or more selected photographs are no longer available.']);
            }

            Image::query()->whereKey($ids->all())->delete();
        });
    }
}
