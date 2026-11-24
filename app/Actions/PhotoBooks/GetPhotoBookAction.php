<?php

namespace App\Actions\PhotoBooks;

use App\Models\PhotoBook;

class GetPhotoBookAction
{
    /** @return array{title: string, description: string, image_ids: list<int>, cover_image_id: int|null} */
    public function handle(string $slug): array
    {
        $photoBook = PhotoBook::query()->where('slug', $slug)->firstOrFail();

        $imageIds = [];
        foreach ($photoBook->images()->pluck('images.id') as $id) {
            $imageIds[] = (int) $id;
        }

        return [
            'title' => $photoBook->title,
            'description' => $photoBook->description,
            'image_ids' => $imageIds,
            'cover_image_id' => in_array($photoBook->cover_image_id, $imageIds, true)
                ? $photoBook->cover_image_id
                : null,
        ];
    }
}
