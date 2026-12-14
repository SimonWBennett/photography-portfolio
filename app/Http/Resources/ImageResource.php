<?php

namespace App\Http\Resources;

use App\Enums\ImageStatus;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Image */
class ImageResource extends JsonResource
{
    /** @return array{slug: string, title: string, status: value-of<ImageStatus>, thumbnail: string|null, url: string|null, alt_text: string|null, caption: string|null} */
    public function toArray(Request $request): array
    {
        return [
            ...ImageOptionResource::make($this->resource)->toArray($request),
            'status' => $this->status->value,
            'alt_text' => $this->alt_text,
            'caption' => $this->caption,
        ];
    }
}
