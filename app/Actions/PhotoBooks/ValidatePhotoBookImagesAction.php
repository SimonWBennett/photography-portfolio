<?php

namespace App\Actions\PhotoBooks;

use App\Data\PhotoBookImageSelection;
use App\Models\Image;
use Illuminate\Validation\ValidationException;

class ValidatePhotoBookImagesAction
{
    /**
     * @param  array<array-key, mixed>  $imageIds
     */
    public function handle(array $imageIds, mixed $coverImageId): PhotoBookImageSelection
    {
        $ids = [];
        foreach ($imageIds as $imageId) {
            $id = $this->imageId($imageId);

            if ($id !== false) {
                $ids[] = $id;
            }
        }

        if (! array_is_list($imageIds) || count(array_unique($ids)) !== count($imageIds)) {
            throw ValidationException::withMessages(['image_ids' => 'Select a list of distinct image IDs.']);
        }

        $cover = $coverImageId === null ? null : $this->imageId($coverImageId);

        if ($cover === false || ($cover !== null && ! in_array($cover, $ids, true))) {
            throw ValidationException::withMessages(['cover_image_id' => 'The cover image must be one of the selected images.']);
        }

        $availableIds = Image::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id')->all();

        if (array_diff($ids, $availableIds) !== []) {
            throw ValidationException::withMessages(['image_ids' => 'One or more selected images are no longer available.']);
        }

        return new PhotoBookImageSelection($ids, $cover);
    }

    private function imageId(mixed $id): int|false
    {
        return is_int($id) || is_string($id) ? filter_var($id, FILTER_VALIDATE_INT) : false;
    }
}
