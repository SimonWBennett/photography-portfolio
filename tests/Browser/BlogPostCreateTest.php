<?php

use App\Models\BlogPost;
use App\Models\User;
use Carbon\CarbonImmutable;

it('hides the publish time and discards it when saving a draft', function () {
    $this->actingAs(User::factory()->create());

    visit(route('admin.blog-posts.index', absolute: false))
        ->click('Create Blog Post')
        ->type('#title', 'Morning light')
        ->type('#summary', 'At sunrise')
        ->typeSlowly('#body [contenteditable="true"]', '**Dawn** on the coast', 15)
        ->fill('#published_at', '2035-01-10T09:30')
        ->click('#draft')
        ->assertMissing('#published_at:visible')
        ->click('Save draft')
        ->assertSee('Morning light')
        ->assertSee('Draft')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseHas(BlogPost::class, [
        'slug' => 'morning-light',
        'body' => '**Dawn** on the coast',
        'published_at' => null,
    ]);
});

it('schedules a future post using the selected local time and custom slug', function () {
    $this->actingAs(User::factory()->create());

    $page = visit(route('admin.blog-posts.create', absolute: false))
        ->type('#title', 'Forest walk')
        ->type('#slug', 'winter-woods')
        ->type('#summary', 'An afternoon walk')
        ->type('#body [contenteditable="true"]', 'A snowy day')
        ->fill('#published_at', '2035-01-10T15:30')
        ->click('#draft')->click('#draft')
        ->assertVisible('#published_at');
    $utc = $page->script('new Date("2035-01-10T15:30").toISOString()');

    $page->click('Create post')->assertSee('Forest walk')
        ->assertSee('Scheduled')->assertSee('10 Jan 2035')->assertSee('15:30')
        ->assertDontSee('Draft')->assertNoJavaScriptErrors();

    $this->assertDatabaseHas(BlogPost::class, [
        'slug' => 'winter-woods',
        'published_at' => CarbonImmutable::parse($utc)->utc()->toDateTimeString(),
    ]);
});

it('pastes only Markdown text and keeps existing work after a rejected paste', function () {
    $this->actingAs(User::factory()->create());
    $page = visit(route('admin.blog-posts.create', absolute: false))
        ->click('#body [contenteditable="true"]');

    $page->script(<<<'JS'
        window.pasteBody = (text) => {
            const clipboardData = new DataTransfer();
            clipboardData.setData('text/plain', text);
            clipboardData.setData('text/html', '<u>Rich text</u>');
            document.activeElement.dispatchEvent(new ClipboardEvent('paste', {clipboardData, bubbles: true, cancelable: true}));
        };
        window.pasteBody('**Forest**');
    JS);

    $page->assertVisible('#body strong')->assertDontSee('Rich text')
        ->assertValue('input[name="body"]', '**Forest**');

    $page->script('window.pasteBody("<script>run()</script>")');
    $page->assertSee('Paste Markdown without HTML or scripts.');
    $page->script('window.pasteBody("~~~text\\nUnsupported code block\\n~~~")');
    $page->assertSee('Unsupported content. Your previous text was kept.')
        ->assertValue('input[name="body"]', '**Forest**')
        ->assertSee('Forest')->assertNoJavaScriptErrors();
});

it('rejects unsafe editor contents without creating a post', function (string $body) {
    $this->actingAs(User::factory()->create());

    visit(route('admin.blog-posts.create', absolute: false))
        ->type('#title', 'A walk')
        ->type('#summary', 'In the woods')
        ->type('#body [contenteditable="true"]', $body)
        ->click('#draft')->click('Save draft')
        ->assertSee('The body must not contain HTML, JavaScript or unsafe links.')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseCount(BlogPost::class, 0);
})->with(['HTML' => '<b>unsafe</b>', 'JavaScript' => 'alert(1)']);
