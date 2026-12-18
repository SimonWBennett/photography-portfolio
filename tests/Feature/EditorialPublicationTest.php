<?php

use App\Models\BlogPost;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('publishes at the exact UTC instant when an offset moves the date back to leap day', function (string $store, string $path) {
    $this->travelTo('2032-02-29 23:29:59');
    $input = [
        'title' => 'Night sky',
        'body' => 'After dark',
        'published_at' => '2032-03-01T00:30:00+01:00',
    ];
    if ($store === 'admin.blog-posts.store') {
        $input['summary'] = 'A winter evening';
    }

    $this->actingAsAdmin()->postJson(route($store), $input)
        ->assertCreated()->assertJsonPath('data.published_at', '2032-02-29T23:30:00.000000Z');

    $this->get($path)->assertNotFound();
    $this->travel(1)->second();
    $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->where('title', 'Night sky'));
})->with([
    'page' => ['admin.pages.store', '/night-sky'],
    'blog post' => ['admin.blog-posts.store', '/blog/night-sky'],
]);

it('paginates simultaneous posts in a stable order without repeating or skipping the boundary post', function () {
    $this->freezeSecond();
    $posts = BlogPost::factory()->count(11)->create(['published_at' => now()]);
    $secondPage = route('blog.index', ['page' => 2]);

    $this->get(route('blog.index'))->assertInertia(fn (Assert $page) => $page
        ->has('posts', 10)->where('posts.0.slug', $posts[10]->slug)->where('posts.9.slug', $posts[1]->slug)
        ->where('newer', null)->where('older', $secondPage));

    $this->get($secondPage)->assertInertia(fn (Assert $page) => $page
        ->has('posts', 1)->where('posts.0.slug', $posts[0]->slug)
        ->where('newer', route('blog.index', ['page' => 1]))->where('older', null));
});
