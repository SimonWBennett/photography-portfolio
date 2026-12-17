<?php

namespace App\Http\Resources;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Image */
class ImageEditResource extends JsonResource
{
    /** @return array{slug: string, title: string, alt_text: string|null, caption: string|null, url: string|null, original_url: string|null, exif: array<array-key, mixed>|null} */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'alt_text' => $this->alt_text,
            'caption' => $this->caption,
            'url' => $this->resource->previewUrl(),
            'original_url' => $this->resource->getFirstMedia('images')?->getFullUrl(),
            'exif' => $this->exif_data,
        ];
    }
}
