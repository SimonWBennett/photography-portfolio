<?php

namespace App\Actions\BlogPosts;

use App\Http\Resources\BlogPostListResource;
use App\Models\BlogPost;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GetBlogPostsAction
{
    public function handle(): AnonymousResourceCollection
    {
        return BlogPostListResource::collection(
            BlogPost::query()->latest('id')->get(['id', 'title', 'slug', 'summary', 'published_at'])
        );
    }
}
