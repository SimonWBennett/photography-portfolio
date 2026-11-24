<?php

namespace App\Actions\PhotoBooks;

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
            $cover = $photoBook->getAttribute('has_selected_cover') ? $photoBook->coverImage : null;
            $media = $cover?->getFirstMedia('images');

            $items[] = [
                'id' => $photoBook->id,
                'title' => $photoBook->title,
                'description' => $photoBook->description,
                'images_count' => $photoBook->images_count,
                'cover_url' => $media?->hasGeneratedConversion('thumbnail')
                    ? $media->getFullUrl('thumbnail')
                    : $media?->getFullUrl(),
                'cover_alt' => $cover?->alt_text ?: $cover?->title,
                'edit_url' => route('admin.photo-books.edit', ['slug' => $photoBook->slug], absolute: false),
            ];
        }

        return $items;
    }
}
