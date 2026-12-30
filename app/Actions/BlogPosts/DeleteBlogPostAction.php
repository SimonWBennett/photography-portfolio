<?php

namespace App\Actions\BlogPosts;

use App\Actions\DeleteEditorialResourceAction;
use App\Models\BlogPost;
use App\Models\User;

class DeleteBlogPostAction
{
    public function __construct(private DeleteEditorialResourceAction $delete) {}

    public function handle(BlogPost $post, User $actor): void
    {
        $this->delete->handle($actor, $post);
    }
}
