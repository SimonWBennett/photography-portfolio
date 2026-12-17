<?php

use App\Models\BlogPost;

it('lets guests browse older posts, read formatted content and return to the blog', function () {
    $this->travelTo('2030-02-15 12:00:00');
    BlogPost::factory()->create([
        'title' => 'Morning in Swaledale',
        'published_at' => now()->subDay(),
        'body' => "## Before sunrise\n\nThe **first light** on the fell.",
    ]);
    BlogPost::factory()->count(10)->create(['published_at' => now()]);

    visit(route('blog.index', absolute: false))
        ->assertDontSee('Morning in Swaledale')
        ->click('Older posts')->assertSee('Newer posts')
        ->click('Morning in Swaledale')
        ->assertSee('Before sunrise')
        ->assertVisible('.markdown-body h2')->assertVisible('.markdown-body strong')
        ->click('All posts')->assertSee('Older posts')
        ->assertNoJavaScriptErrors();
});
