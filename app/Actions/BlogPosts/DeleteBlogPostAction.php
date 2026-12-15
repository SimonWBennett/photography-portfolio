<?php

namespace App\Actions\BlogPosts;

use App\Models\BlogPost;

class DeleteBlogPostAction
{
    public function handle(BlogPost $post): void
    {
        $post->delete();
    }
}
