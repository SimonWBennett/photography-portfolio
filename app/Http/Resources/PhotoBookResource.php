<?php

namespace App\Http\Resources;

use App\Models\PhotoBook;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PhotoBook
 *
 * @property-read int $images_count
 */
class PhotoBookResource extends JsonResource
{
    /** @return array{id: int, title: string, description: string, images_count: int, cover_url: string|null, cover_alt: string|null, edit_url: string|null} */
    public function toArray(Request $request): array
    {
        $cover = $this->getAttribute('has_selected_cover') ? $this->coverImage : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'images_count' => $this->images_count,
            'cover_url' => $cover?->thumbnailUrl() ?? $cover?->previewUrl(),
            'cover_alt' => $cover?->alt_text ?: $cover?->title,
            'edit_url' => $request->user()?->can('photo-books.manage') ? route('admin.photo-books.edit', $this->resource, absolute: false) : null,
        ];
    }
}
