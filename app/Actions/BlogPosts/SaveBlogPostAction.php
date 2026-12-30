<?php

namespace App\Actions\BlogPosts;

use App\Actions\RecordEditorialAuditAction;
use App\Data\BlogPostData;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveBlogPostAction
{
    public function __construct(private RecordEditorialAuditAction $audit) {}

    public function handle(BlogPost $post, BlogPostData $data, ?User $actor = null, bool $preservePublication = false): BlogPost
    {
        try {
            return DB::transaction(function () use ($post, $data, $actor, $preservePublication): BlogPost {
                if ($post->exists) {
                    $post = BlogPost::query()->whereKey($post->getKey())->lockForUpdate()->firstOrFail();
                }

                $previous = $post->published_at;
                $post->fill([
                    'title' => $data->title,
                    'slug' => $data->slug,
                    'summary' => $data->summary,
                    'body' => $data->body,
                    'published_at' => $preservePublication ? $previous : $data->publishedAt,
                ]);

                if ($post->saveEditorialContent() && $actor !== null) {
                    $this->audit->recordDatedPublication($actor, $post, $previous);
                }

                return $post;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken.']);
        }
    }
}
