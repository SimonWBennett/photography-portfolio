<?php

namespace App\Actions\PhotoBooks;

use App\Data\PhotoBookImageSelection;
use App\Models\Image;
use App\Support\CollectionLimits;
use Illuminate\Validation\ValidationException;

class ValidatePhotoBookImagesAction
{
    /**
     * @param  array<array-key, mixed>  $imageSlugs
     */
    public function handle(array $imageSlugs, mixed $coverImageSlug): PhotoBookImageSelection
    {
        $limit = CollectionLimits::get('photo_book_images', 250);
        if (count($imageSlugs) > $limit) {
            throw ValidationException::withMessages(['image_slugs' => __('validation.max.array', ['attribute' => 'image slugs', 'max' => $limit])]);
        }

        $slugs = array_filter($imageSlugs, is_string(...));

        if (! array_is_list($imageSlugs) || count(array_unique($slugs)) !== count($imageSlugs)) {
            throw ValidationException::withMessages(['image_slugs' => 'Select a list of distinct images.']);
        }

        if ($coverImageSlug !== null && ! in_array($coverImageSlug, $slugs, true)) {
            throw ValidationException::withMessages(['cover_image_slug' => 'The cover image must be one of the selected images.']);
        }

        $idsBySlug = Image::query()->whereIn('slug', $slugs)->orderBy('id')->lockForUpdate()->pluck('id', 'slug')->all();

        if (array_diff($slugs, array_keys($idsBySlug)) !== []) {
            throw ValidationException::withMessages(['image_slugs' => 'One or more selected images are no longer available.']);
        }

        return new PhotoBookImageSelection(
            array_map(fn (string $slug): int => $idsBySlug[$slug], array_values($slugs)),
            is_string($coverImageSlug) ? $idsBySlug[$coverImageSlug] : null,
        );
    }
}
