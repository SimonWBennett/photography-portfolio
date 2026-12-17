<?php

namespace App\Http\Resources;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Page */
class PageOptionResource extends JsonResource
{
    /** @return array{id:int,title:string,slug:string,status:string} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'status' => match (true) {
                $this->published_at === null => 'Draft',
                $this->published_at->isFuture() => 'Scheduled',
                default => 'Published',
            },
        ];
    }
}
