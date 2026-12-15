<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Support\BlogImageExtension;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BlogPostController extends Controller
{
    public function index(): Response
    {
        $posts = BlogPost::query()
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->latest('id')
            ->simplePaginate(10, ['slug', 'title', 'summary', 'published_at']);

        return Inertia::render('blog/index', [
            'posts' => $posts->getCollection()->map(fn (BlogPost $post): array => [
                'slug' => $post->slug,
                'title' => $post->title,
                'summary' => $post->summary,
                'published_at' => $post->published_at?->toISOString(),
            ]),
            'older' => $posts->nextPageUrl(),
            'newer' => $posts->previousPageUrl(),
        ]);
    }

    public function show(BlogPost $blogPost): Response
    {
        abort_if($blogPost->published_at === null || $blogPost->published_at->isFuture(), 404);

        return Inertia::render('blog/show', [
            'title' => $blogPost->title,
            'summary' => $blogPost->summary,
            'published_at' => $blogPost->published_at->toISOString(),
            'bodyHtml' => Str::markdown($blogPost->body, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ], [new BlogImageExtension]),
        ]);
    }
}
