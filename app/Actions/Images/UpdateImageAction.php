<?php

namespace App\Actions\Images;

use App\Models\Image;

final class UpdateImageAction
{
    public static function updateMetadata(
        Image $image,
        string $title,
        ?string $altText = null,
        ?string $caption = null,
    ): void {
        $image->update([
            'title' => $title,
            'alt_text' => $altText,
            'caption' => $caption,
        ]);
    }
}
