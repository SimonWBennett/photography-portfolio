<?php

namespace App\Http\Resources;

use App\Models\PhotoBook;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PhotoBook */
class PhotoBookEditResource extends JsonResource
{
    /** @return array{title: string, description: string, image_ids: list<int>, cover_image_id: int|null} */
    public function toArray(Request $request): array
    {
        $imageIds = array_values($this->images->pluck('id')->all());

        return [
            'title' => $this->title,
            'description' => $this->description,
            'image_ids' => $imageIds,
            'cover_image_id' => in_array($this->cover_image_id, $imageIds, true)
                ? $this->cover_image_id
                : null,
        ];
    }
}
