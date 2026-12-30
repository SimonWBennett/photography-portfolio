<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BlogPosts\DeleteBlogPostAction;
use App\Actions\BlogPosts\GetBlogPostsAction;
use App\Actions\BlogPosts\SaveBlogPostAction;
use App\Actions\Images\GetImagesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogPosts\SaveBlogPostRequest;
use App\Http\Resources\BlogPostResource;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class BlogPostController extends Controller
{
    public function index(GetBlogPostsAction $getBlogPosts): InertiaResponse
    {
        return Inertia::render('admin/blog-posts/index', [
            'blogPosts' => $getBlogPosts->handle(),
        ]);
    }

    public function create(Request $request, GetImagesAction $getImages): InertiaResponse|BlogPostResource
    {
        return $request->expectsJson()
            ? new BlogPostResource(new BlogPost)
            : Inertia::render('admin/blog-posts/create', [
                'images' => Inertia::optional(fn () => $request->user()->can('images.read') ? $getImages->paginate(selector: true, requireMedia: true) : null),
            ]);
    }

    public function store(SaveBlogPostRequest $request, SaveBlogPostAction $save): RedirectResponse|BlogPostResource
    {
        $post = $save->handle(new BlogPost, $request->blogPostData(), $request->user());

        return $request->expectsJson()
            ? new BlogPostResource($post)
            : to_route('admin.blog-posts.index');
    }

    public function show(Request $request, BlogPost $blogPost): InertiaResponse|BlogPostResource
    {
        $resource = new BlogPostResource($blogPost);

        return $request->expectsJson()
            ? $resource
            : Inertia::render('admin/blog-posts/show', ['blogPost' => $resource->resolve($request)]);
    }

    public function edit(Request $request, BlogPost $blogPost, GetImagesAction $getImages): InertiaResponse|BlogPostResource
    {
        $resource = new BlogPostResource($blogPost);

        return $request->expectsJson()
            ? $resource
            : Inertia::render('admin/blog-posts/edit', [
                'blogPost' => $resource->toArray($request),
                'images' => Inertia::optional(fn () => $request->user()->can('images.read') ? $getImages->paginate(selector: true, requireMedia: true) : null),
            ]);
    }

    public function update(SaveBlogPostRequest $request, BlogPost $blogPost, SaveBlogPostAction $save): RedirectResponse|BlogPostResource
    {
        $post = $save->handle($blogPost, $request->blogPostData(), $request->user(), preservePublication: ! $request->safe()->has('published_at'));

        return $request->expectsJson()
            ? new BlogPostResource($post)
            : to_route('admin.blog-posts.index');
    }

    public function destroy(Request $request, BlogPost $blogPost, DeleteBlogPostAction $delete): RedirectResponse|Response
    {
        $delete->handle($blogPost, $request->user());

        return $request->expectsJson()
            ? response()->noContent()
            : to_route('admin.blog-posts.index');
    }
}
