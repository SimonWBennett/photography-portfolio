<?php

namespace App\Http\Resources;

use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MenuItem */
class MenuItemResource extends JsonResource
{
    /** @return array{id: int, text: string, href: ?string, page_id: ?int, parent_id: int, position: int, is_active: bool, page: array{id: int, title: string, slug: string, status: string}|null} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'href' => $this->href,
            'page_id' => $this->page_id,
            'page' => $this->resource->relationLoaded('page') && $this->page
                ? PageOptionResource::make($this->page)->toArray($request) : null,
            'parent_id' => $this->parent_id,
            'position' => $this->position,
            'is_active' => $this->is_active,
        ];
    }
}
