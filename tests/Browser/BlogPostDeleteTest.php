<?php

use App\Models\BlogPost;
use App\Models\User;

it('confirms deletion from the index and leaves other posts intact', function () {
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create(['title' => 'Winter morning']);
    $other = BlogPost::factory()->create(['title' => 'Spring sunrise']);

    $button = 'li:has-text("Winter morning") button:text-is("Delete")';
    $page = visit(route('admin.blog-posts.index', absolute: false))
        ->click($button)->assertSee('Delete blog post?')
        ->assertDontSee('This action cannot be undone.')
        ->click('Cancel')->assertMissing('[role="dialog"]');
    $this->assertNotSoftDeleted($post);

    $page->click($button)->click('Confirm deletion')
        ->assertDontSee('Winter morning')->assertSee('Spring sunrise')->assertNoJavaScriptErrors();

    $this->assertSoftDeleted($post);
    $this->assertNotSoftDeleted($other);
});

it('soft deletes from edit without saving pending changes and returns to the index', function () {
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create(['title' => 'Morning mist']);

    visit(route('admin.blog-posts.edit', $post, false))
        ->type('#slug', 'unsaved-slug')
        ->click('Delete')->assertSee('Morning mist')
        ->click('Confirm deletion')->assertSee('No blog posts yet.')
        ->assertNoJavaScriptErrors();

    $this->assertSoftDeleted(BlogPost::class, ['id' => $post->id, 'slug' => $post->slug]);
});
