<?php

namespace App\Actions\Images;

use App\Models\Image;

final class DeleteImagesAction
{
    public static function deleteImage(Image $image): void
    {
        $image->delete();
    }

    /**
     * @param  array<int, int>  $ids
     */
    public static function deleteSelectedImages(array $ids): void
    {
        Image::query()->whereIn('id', $ids)->delete();
    }
}
