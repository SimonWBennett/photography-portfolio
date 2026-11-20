<?php

namespace App\Actions\Images;

use App\Enums\ImageStatus;
use App\Models\Image;

final class GetImagesAction
{
    /**
     * @return list<array{id: int, title: string, status: value-of<ImageStatus>, thumbnail: string|null, url: string|null, alt_text: string|null, caption: string|null}>
     */
    public static function getAllImages(): array
    {
        $images = Image::query()
            ->with('media')
            ->orderBy('id')
            ->get();

        $items = [];
        foreach ($images as $image) {
            $media = $image->getFirstMedia('images');
            $thumbnail = $media?->hasGeneratedConversion('thumbnail')
                ? $media->getFullUrl('thumbnail')
                : null;

            $items[] = [
                'id' => $image->id,
                'title' => $image->title,
                'status' => $image->status->value,
                'thumbnail' => $thumbnail,
                'url' => $media?->getFullUrl(),
                'alt_text' => $image->alt_text,
                'caption' => $image->caption,
            ];
        }

        return $items;
    }

    /**
     * @return array{id: int, title: string, alt_text: string|null, caption: string|null, url: string|null}
     */
    public static function getImageForEdit(Image $image): array
    {
        $image->loadMissing('media');

        return [
            'id' => $image->id,
            'title' => $image->title,
            'alt_text' => $image->alt_text,
            'caption' => $image->caption,
            'url' => $image->getFirstMedia('images')?->getFullUrl(),
            'exif' => $image->exif_data,
        ];
    }
}
