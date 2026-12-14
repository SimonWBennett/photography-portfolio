<?php

namespace App\Actions\Images;

use App\Models\Image;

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
        Image::query()->whereIn('slug', $slugs)->delete();
    }
}
