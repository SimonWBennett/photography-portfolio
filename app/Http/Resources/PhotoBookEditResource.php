<?php

namespace App\Http\Resources;

use App\Models\PhotoBook;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PhotoBook */
class PhotoBookEditResource extends JsonResource
{
    /** @return array{title: string, description: string, image_slugs: list<string>, cover_image_slug: string|null, published: bool} */
    public function toArray(Request $request): array
    {
        $slugsById = [];
        foreach ($this->images as $image) {
            $slugsById[$image->id] = $image->slug;
        }

        return [
            'title' => $this->title,
            'description' => $this->description,
            'published' => $this->published,
            'image_slugs' => array_values($slugsById),
            'cover_image_slug' => $slugsById[$this->cover_image_id] ?? null,
        ];
    }
}
