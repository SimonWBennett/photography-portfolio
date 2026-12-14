<?php

namespace App\Actions\PhotoBooks;

use App\Http\Resources\PhotoBookEditResource;
use App\Models\PhotoBook;

class GetPhotoBookAction
{
    /** @return array{title: string, description: string, image_slugs: list<string>, cover_image_slug: string|null, cover: array<string,mixed>|null, published: bool} */
    public function handle(PhotoBook $photoBook): array
    {
        $photoBook->load(['images:id,slug', 'coverImage.media']);

        return PhotoBookEditResource::make($photoBook)->toArray(request());
    }
}
