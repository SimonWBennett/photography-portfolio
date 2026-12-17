<?php

namespace App\Http\Resources;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Page */
class PageListResource extends JsonResource
{
    /** @return array{id: int, title: string, slug: string, published_at: string|null, is_scheduled: bool} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'published_at' => $this->published_at?->toISOString(),
            'is_scheduled' => $this->published_at?->isFuture() ?? false,
        ];
    }
}
