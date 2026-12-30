<?php

namespace App\Actions\PhotoBooks;

use App\Actions\RecordEditorialAuditAction;
use App\Models\PhotoBook;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePhotoBookAction
{
    public function __construct(private ValidatePhotoBookImagesAction $validateImages, private RecordEditorialAuditAction $audit) {}

    /**
     * @param  array{title: string, slug: string, description: string, image_slugs: list<string>, cover_image_slug?: string|null, published?: bool}  $data
     */
    public function handle(array $data, ?User $actor = null): void
    {
        DB::transaction(function () use ($data, $actor): void {
            $selection = $this->validateImages->handle($data['image_slugs'], $data['cover_image_slug'] ?? null);

            try {
                $photoBook = PhotoBook::create([
                    'title' => $data['title'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                    'published' => $data['published'] ?? false,
                    'cover_image_id' => $selection->coverImageId,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'slug' => 'A photo book already uses the slug generated from this title.',
                ]);
            }

            $photoBook->images()->attach($selection->imageIds);

            if ($photoBook->exists && $photoBook->published && $actor !== null) {
                $this->audit->handle($actor, $photoBook, 'published');
            }
        });
    }
}
