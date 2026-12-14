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
    public function handle(string $slug, array $data): void
    {
        DB::transaction(function () use ($slug, $data): void {
            $photoBook = PhotoBook::query()->where('slug', $slug)->lockForUpdate()->firstOrFail();

            $selection = $this->validateImages->handle($data['image_slugs'], $data['cover_image_slug'] ?? null);

            $photoBook->update([
                'title' => $data['title'],
                'description' => $data['description'],
                'published' => $data['published'] ?? $photoBook->published,
                'cover_image_id' => $selection->coverImageId,
            ]);

            $photoBook->images()->sync($selection->imageIds);
        });
    }
}
