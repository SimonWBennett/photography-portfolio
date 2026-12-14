<?php

namespace App\Actions\Images;

use App\Enums\ImageStatus;
use App\Http\Resources\ImageEditResource;
use App\Http\Resources\ImageResource;
use App\Models\Image;

final class GetImagesAction
{
    /**
     * @return list<array{slug: string, title: string, status: value-of<ImageStatus>, thumbnail: string|null, url: string|null, alt_text: string|null, caption: string|null}>
     */
    public function getAllImages(): array
    {
        $images = Image::query()
            ->with('media')
            ->orderBy('id')
            ->get();

        $items = [];
        foreach ($images as $image) {
            $items[] = ImageResource::make($image)->toArray(request());
        }

        return $items;
    }

    /**
     * @return array{slug: string, title: string, alt_text: string|null, caption: string|null, url: string|null, exif: array<array-key, mixed>|null}
     */
    public function getImageForEdit(Image $image): array
    {
        $image->loadMissing('media');

        return ImageEditResource::make($image)->toArray(request());
    }
}
