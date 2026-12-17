<?php

namespace App\Actions\Pages;

use App\Http\Resources\PageListResource;
use App\Http\Resources\PageOptionResource;
use App\Models\Page;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GetPagesAction
{
    public function options(): AnonymousResourceCollection
    {
        return PageOptionResource::collection(Page::query()->orderBy('title')->get(['id', 'title', 'slug', 'published_at']));
    }

    public function handle(): AnonymousResourceCollection
    {
        return PageListResource::collection(
            Page::query()->latest('id')->get(['id', 'title', 'slug', 'published_at'])
        );
    }
}
