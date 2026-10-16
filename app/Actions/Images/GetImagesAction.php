<?php

namespace App\Actions\Images;

use App\Models\Image;
use Illuminate\Support\Collection;

final class GetImagesAction
{
    /**
     * @return Collection<int, array{id: int<0, max>, title: string, status: 'complete'|'failed'|'processing'|'staged', thumbnail: string|null, url: string|null, alt_text: string|null, caption: string|null}>
     */
    public static function getAllImages(): Collection
    {
        return Image::query()
            ->with('media')
            ->orderBy('id')
            ->get()
            ->map(function (Image $image): array {
                $media = $image->getFirstMedia('images');
                $thumbnail = $media?->hasGeneratedConversion('thumbnail')
                    ? $media->getFullUrl('thumbnail')
                    : null;

                return [
                    'id' => $image->id,
                    'title' => $image->title,
                    'status' => $image->status->value,
                    'thumbnail' => $thumbnail,
                    'url' => $media?->getFullUrl(),
                    'alt_text' => $image->alt_text,
                    'caption' => $image->caption,

                ];
            });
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
