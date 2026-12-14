<?php

namespace App\Actions\PhotoBooks;

use App\Models\PhotoBook;
use Illuminate\Support\Facades\DB;

class UpdatePhotoBookAction
{
    public function __construct(private ValidatePhotoBookImagesAction $validateImages) {}

    /**
     * @param  array{title: string, description: string, image_slugs: list<string>, cover_image_slug?: string|null, published?: bool}  $data
     */
    public function handle(PhotoBook $photoBook, array $data): void
    {
        DB::transaction(function () use ($photoBook, $data): void {
            $lockedBook = PhotoBook::query()->lockForUpdate()->findOrFail($photoBook->id);

            $selection = $this->validateImages->handle($data['image_slugs'], $data['cover_image_slug'] ?? null);

            $lockedBook->update([
                'title' => $data['title'],
                'description' => $data['description'],
                'published' => $data['published'] ?? $lockedBook->published,
                'cover_image_id' => $selection->coverImageId,
            ]);

            $lockedBook->images()->sync($selection->imageIds);
        });
    }
}
