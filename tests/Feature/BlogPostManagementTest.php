<?php

use App\Models\BlogPost;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists active blog posts without sending their bodies', function () {
    $post = BlogPost::factory()->create();
    BlogPost::factory()->trashed()->create();

    $this->withoutVite()->actingAsAdmin()
        ->get(route('admin.blog-posts.index'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/blog-posts/index')
            ->has('blogPosts.data', 1)
            ->where('blogPosts.data.0.title', $post->title)
            ->where('blogPosts.data.0.summary', $post->summary)
            ->missing('blogPosts.data.0.body'));
});

it('marks only future posts as scheduled on the index', function () {
    $this->travelTo('2030-04-10 12:00:00');
    BlogPost::factory()->create(['published_at' => now()->subDay()]);
    BlogPost::factory()->create(['published_at' => now()]);
    BlogPost::factory()->create(['published_at' => now()->addSecond()]);

    $this->withoutVite()->actingAsAdmin()
        ->get(route('admin.blog-posts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('blogPosts.data.0.is_scheduled', true)
            ->where('blogPosts.data.0.published_at', '2030-04-10T12:00:01.000000Z')
            ->where('blogPosts.data.1.is_scheduled', false)
            ->where('blogPosts.data.2.is_scheduled', false)
            ->where('blogPosts.data.2.published_at', '2030-04-09T12:00:00.000000Z'));
});

it('returns 401 to guests for all blog post routes', function () {
    $post = BlogPost::factory()->create();

    $this->getJson(route('admin.blog-posts.index'))->assertUnauthorized();
    $this->getJson(route('admin.blog-posts.show', $post))->assertUnauthorized();
    $this->getJson(route('admin.blog-posts.create'))->assertUnauthorized();
    $this->postJson(route('admin.blog-posts.store'))->assertUnauthorized();
    $this->getJson(route('admin.blog-posts.edit', $post))->assertUnauthorized();
    $this->putJson(route('admin.blog-posts.update', $post))->assertUnauthorized();
    $this->deleteJson(route('admin.blog-posts.destroy', $post))->assertUnauthorized();

    $this->assertNotSoftDeleted($post);
});

it('allows read-only blog access to draft JSON and denies readers of other areas', function () {
    $post = BlogPost::factory()->create(['published_at' => null]);
    $url = route('admin.blog-posts.show', $post);
    $reader = User::factory()->withTwoFactor()->create(['permissions' => '04']);

    $this->actingAs($reader)->withSession(['auth.two_factor_user' => $reader->id])
        ->getJson($url)->assertOk()->assertJsonPath('data.body', $post->body)
        ->assertJsonPath('data.summary', $post->summary)->assertJsonPath('data.published_at', null);

    $reader->forceFill(['permissions' => '0400'])->save();
    $this->getJson($url)->assertForbidden()->assertJsonMissingPath('data.body');
});

it('provides draft defaults and saves Markdown without accepting system fields', function () {
    $this->actingAsAdmin();
    $this->getJson(route('admin.blog-posts.create'))
        ->assertOk()->assertJsonPath('data.body', '')->assertJsonPath('data.published_at', null);

    $input = [
        'title' => 'Coast & Hills',
        'summary' => 'Light at dawn',
        'body' => "    exposure: 1/250\n\n## Dawn\n\n> **Fog** over [the hills](https://example.com).\n\n![Sea](/sea.jpg)\n",
    ];

    $response = $this->postJson(route('admin.blog-posts.store'), $input + ['id' => 400, 'deleted_at' => '2025-01-01']);

    $response->assertCreated()->assertJson(['data' => $input + ['slug' => 'coast-and-hills', 'published_at' => null]])
        ->assertJsonStructure(['data' => ['id', 'created_at', 'updated_at']]);
    $this->assertDatabaseHas(BlogPost::class, $input + ['id' => $response->json('data.id'), 'slug' => 'coast-and-hills', 'deleted_at' => null]);
    $this->assertDatabaseMissing(BlogPost::class, ['id' => 400]);
});

it('loads an edit by slug and keeps its URL when scheduling a renamed post', function () {
    $this->actingAsAdmin();
    $post = BlogPost::factory()->create(['slug' => 'sea']);
    $this->getJson(route('admin.blog-posts.edit', 'sea'))
        ->assertOk()->assertJsonPath('data.id', $post->id)->assertJsonPath('data.body', $post->body);

    $changes = ['title' => 'Waves', 'summary' => 'New summary', 'body' => '**High tide**'];
    $response = $this->putJson(route('admin.blog-posts.update', 'sea'), $changes + ['published_at' => '2027-06-01T10:30:00+01:00']);

    $response->assertOk()->assertJsonPath('data.published_at', '2027-06-01T09:30:00.000000Z');
    $this->assertDatabaseHas(BlogPost::class, $changes + ['id' => $post->id, 'slug' => 'sea', 'published_at' => '2027-06-01 09:30:00']);
});

it('preserves a scheduled time when omitted and allows returning to a draft', function () {
    $this->actingAsAdmin();
    $post = BlogPost::factory()->create(['published_at' => '2027-01-01 12:00:00']);
    $input = $post->only('title', 'slug', 'summary', 'body');

    $this->putJson(route('admin.blog-posts.update', $post), $input)
        ->assertOk()->assertJsonPath('data.published_at', '2027-01-01T12:00:00.000000Z');
    $this->putJson(route('admin.blog-posts.update', $post), $input + ['published_at' => null])
        ->assertOk()->assertJsonPath('data.published_at', null);

    $this->assertDatabaseHas(BlogPost::class, ['id' => $post->id, 'published_at' => null]);
});

it('soft deletes posts and returns 404 when editing deleted posts', function () {
    $this->actingAsAdmin();
    $post = BlogPost::factory()->create();

    $this->deleteJson(route('admin.blog-posts.destroy', $post))->assertNoContent();

    $this->assertSoftDeleted($post);
    $this->getJson(route('admin.blog-posts.edit', $post))->assertNotFound();
    $this->putJson(route('admin.blog-posts.update', $post))->assertNotFound();
});

it('returns 422 for missing content', function () {
    $this->actingAsAdmin()->postJson(route('admin.blog-posts.store'))
        ->assertUnprocessable()->assertJsonValidationErrors(['title', 'slug', 'summary', 'body']);

    $this->assertDatabaseCount(BlogPost::class, 0);
});

it('returns 422 for a reserved slug and an invalid publication time', function () {
    $post = BlogPost::factory()->trashed()->create();
    $input = BlogPost::factory()->raw(['slug' => $post->slug, 'published_at' => '2026-02-31 10:00:00']);

    $this->actingAsAdmin()->postJson(route('admin.blog-posts.store'), $input)
        ->assertUnprocessable()->assertJsonValidationErrors(['slug', 'published_at']);

    $this->assertDatabaseCount(BlogPost::class, 1);
});

it('returns 422 for unsafe content and invalid slugs on creation', function () {
    $input = BlogPost::factory()->raw(['slug' => '../path', 'body' => '[open](javascript:alert(1))']);

    $this->actingAsAdmin()->postJson(route('admin.blog-posts.store'), $input)
        ->assertUnprocessable()->assertJsonValidationErrors(['slug', 'body']);

    $this->assertDatabaseCount(BlogPost::class, 0);
});

it('returns 422 without changing a post for unsafe input', function (string $field, string $value) {
    $post = BlogPost::factory()->create();
    $input = BlogPost::factory()->raw([$field => $value]);

    $this->actingAsAdmin()->putJson(route('admin.blog-posts.update', $post), $input)
        ->assertUnprocessable()->assertJsonValidationErrors([$field => "The $field must not contain HTML, JavaScript or unsafe links."]);

    $this->assertDatabaseHas(BlogPost::class, $post->getAttributes());
})->with([
    'title HTML' => ['title', '<b>Sunrise</b>'],
    'summary HTML' => ['summary', '<img src=x onerror=alert(1)>'],
    'script element' => ['body', '<script>alert(1)</script>'],
    'unfinished HTML block' => ['body', "Field notes\n\n<script"],
    'encoded markup' => ['body', '&lt;iframe src=x&gt;'],
    'inline script call' => ['body', 'alert(1)'],
    'DOM access' => ['body', 'document.cookie'],
    'event handler' => ['body', 'onerror=run()'],
    'JavaScript URL' => ['body', '[link](JaVaScRiPt:run())'],
    'encoded scheme' => ['body', '[link](java%73cript%3Aalert)'],
    'control in scheme' => ['body', '[link](java&#x09;script:alert)'],
    'image data' => ['body', '![pic](data:image/svg+xml;base64,AAAA)'],
    'reference link' => ['body', "[file][x]\n\n[x]: file:///secret"],
    'JavaScript block' => ['body', "~~~js\nconst x = 1;\n~~~"],
]);
