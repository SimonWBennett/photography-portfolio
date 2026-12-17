<?php

namespace App\Actions\BlogPosts;

use App\Data\BlogPostData;
use App\Models\BlogPost;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class SaveBlogPostAction
{
    public function handle(BlogPost $post, BlogPostData $data): BlogPost
    {
        $post->fill([
            'title' => $data->title,
            'slug' => $data->slug,
            'summary' => $data->summary,
            'body' => $data->body,
            'published_at' => $data->publishedAt,
        ]);

        try {
            $post->saveEditorialContent();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken.']);
        }

        return $post;
    }
}
