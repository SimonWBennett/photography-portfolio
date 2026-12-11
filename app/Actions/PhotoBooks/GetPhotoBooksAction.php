<?php

namespace App\Actions\PhotoBooks;

use App\Http\Resources\PhotoBookResource;
use App\Models\PhotoBook;

class GetPhotoBooksAction
{
    /** @return list<array{id: int, title: string, description: string, images_count: int, cover_url: string|null, cover_alt: string|null, edit_url: string}> */
    public function handle(): array
    {
        $photoBooks = PhotoBook::query()
            ->with('coverImage.media')
            ->withCount('images')
            ->withExists(['images as has_selected_cover' => fn ($query) => $query->whereColumn('images.id', 'photo_books.cover_image_id')])
            ->get();

        $items = [];
        foreach ($photoBooks as $photoBook) {
            $items[] = PhotoBookResource::make($photoBook)->toArray(request());
        }

        return $items;
    }
}
