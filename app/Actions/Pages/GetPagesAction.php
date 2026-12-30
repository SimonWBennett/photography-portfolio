<?php

namespace App\Actions\Pages;

use App\Http\Resources\PageListResource;
use App\Http\Resources\PageOptionResource;
use App\Models\Page;
use App\Support\CollectionLimits;
use App\Support\CollectionPagination;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GetPagesAction
{
    public function options(string $search): AnonymousResourceCollection
    {
        return PageOptionResource::collection(Page::query()
            ->when($search !== '', fn ($query) => $query->whereLike('title', '%'.$search.'%'))
            ->orderBy('title')->orderBy('id')
            ->limit(CollectionLimits::get('navigation_options', 25))
            ->get(['id', 'title', 'slug', 'published_at']));
    }

    public function handle(): AnonymousResourceCollection
    {
        return PageListResource::collection(
            CollectionPagination::paginate(
                Page::query()->latest('id')->select(['id', 'title', 'slug', 'published_at']),
                CollectionLimits::get('admin_page_size', 25),
            )
        );
    }
}
