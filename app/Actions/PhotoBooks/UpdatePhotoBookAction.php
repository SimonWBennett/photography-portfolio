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
    public function handle(PhotoBook $photoBook, array $data, bool $canSelectImages = true): void
    {
        DB::transaction(function () use ($photoBook, $data, $canSelectImages): void {
            $lockedBook = PhotoBook::query()->lockForUpdate()->findOrFail($photoBook->id);

            $selection = $canSelectImages
                ? $this->validateImages->handle($data['image_slugs'], $data['cover_image_slug'] ?? null)
                : null;

            $lockedBook->update([
                'title' => $data['title'],
                'description' => $data['description'],
                'published' => $data['published'] ?? $lockedBook->published,
                ...($selection ? ['cover_image_id' => $selection->coverImageId] : []),
            ]);

            if ($selection) {
                $lockedBook->images()->sync($selection->imageIds);
            }
        });
    }
}
