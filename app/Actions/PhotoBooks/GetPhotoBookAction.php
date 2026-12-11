<?php

namespace App\Actions\PhotoBooks;

use App\Http\Resources\PhotoBookEditResource;
use App\Models\PhotoBook;

class GetPhotoBookAction
{
    /** @return array{title: string, description: string, image_ids: list<int>, cover_image_id: int|null} */
    public function handle(string $slug): array
    {
        $photoBook = PhotoBook::query()
            ->with('images:id')
            ->where('slug', $slug)
            ->firstOrFail();

        return PhotoBookEditResource::make($photoBook)->toArray(request());
    }
}
