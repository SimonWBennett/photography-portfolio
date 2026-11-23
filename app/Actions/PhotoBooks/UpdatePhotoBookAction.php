<?php

namespace App\Actions\PhotoBooks;

use App\Models\PhotoBook;
use Illuminate\Support\Facades\DB;

class UpdatePhotoBookAction
{
    /**
     * @param  array{title: string, description: string, image_ids: list<int|string>, cover_image_id?: int|string|null}  $data
     */
    public function handle(string $slug, array $data): void
    {
        DB::transaction(function () use ($slug, $data): void {
            $photoBook = PhotoBook::query()->where('slug', $slug)->lockForUpdate()->firstOrFail();

            $photoBook->update([
                'title' => $data['title'],
                'description' => $data['description'],
                'cover_image_id' => $data['cover_image_id'] ?? null,
            ]);

            $photoBook->images()->sync($data['image_ids']);
        });
    }
}
