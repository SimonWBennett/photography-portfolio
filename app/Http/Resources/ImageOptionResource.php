<?php

namespace App\Http\Resources;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Image */
class ImageOptionResource extends JsonResource
{
    /** @return array{slug: string, title: string, thumbnail: string|null, url: string|null} */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'thumbnail' => $this->resource->thumbnailUrl(),
            'url' => $this->resource->previewUrl(),
        ];
    }
}
