<?php

use App\Models\BlogPost;
use App\Models\User;

it('opens a draft from the index and schedules it using the original slug for the update', function () {
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create([
        'title' => 'Winter shore',
        'summary' => 'Before dawn',
        'body' => '**Waves**',
    ]);

    visit(route('admin.blog-posts.index', absolute: false))
        ->click('Winter shore')
        ->assertSee('Edit Blog Post')
        ->assertValue('#title', 'Winter shore')
        ->assertValue('#slug', 'winter-shore')
        ->assertValue('#summary', 'Before dawn')
        ->assertVisible('#body strong')
        ->assertSee('Waves')
        ->assertAttribute('#draft', 'aria-checked', 'true')
        ->assertMissing('#published_at:visible')
        ->type('#title', 'Summer shore')
        ->type('#slug', 'summer-coast')
        ->type('#summary', 'Last light')
        ->type('#body [contenteditable="true"]', 'At sunset')
        ->assertValue('input[name="body"]', '**At sunset**')
        ->click('#draft')
        ->fill('#published_at', '2035-01-10T15:30')
        ->click('Save changes')
        ->assertSee('Summer shore')
        ->assertSee('Last light')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseCount(BlogPost::class, 1);
    $this->assertDatabaseHas(BlogPost::class, [
        'id' => $post->id,
        'slug' => 'summer-coast',
        'body' => '**At sunset**',
    ]);
    expect($post->refresh()->published_at)->not->toBeNull();
});

it('keeps the exact Markdown and publication time on a title edit and can return the post to drafts', function () {
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create([
        'body' => "## Winter\n\n- Hills\n- Valleys\n",
        'published_at' => '2035-06-15 10:30:45',
    ]);

    $page = visit(route('admin.blog-posts.edit', $post, false))
        ->assertVisible('#body h2')
        ->assertAttribute('#draft', 'aria-checked', 'false')
        ->assertScript('new Date(document.querySelector("#published_at").value).toISOString()', '2035-06-15T10:30:45.000Z')
        ->type('#title', 'Winter landscapes')
        ->click('Save changes')
        ->assertSee('Winter landscapes');

    $this->assertDatabaseHas(BlogPost::class, [
        'id' => $post->id,
        'body' => $post->body,
        'published_at' => '2035-06-15 10:30:45',
    ]);

    $page->click('Winter landscapes')
        ->assertVisible('#body h2')
        ->click('#draft')
        ->click('Save changes')
        ->assertSee('Winter landscapes')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseHas(BlogPost::class, ['id' => $post->id, 'published_at' => null]);
});

it('retains unsupported Markdown in a plain text field', function () {
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create(['body' => "~~~text\nCoast\n~~~"]);

    visit(route('admin.blog-posts.edit', $post, false))
        ->assertValue('textarea#body', $post->body)
        ->type('#summary', 'Updated coast summary')
        ->click('Save changes')
        ->assertSee('Updated coast summary')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseHas(BlogPost::class, ['id' => $post->id, 'body' => $post->body]);
});
