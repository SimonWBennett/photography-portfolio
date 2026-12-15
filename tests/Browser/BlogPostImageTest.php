<?php

use App\Models\BlogPost;
use App\Models\Image;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('inserts a library photo as Markdown and reopens the image when editing', function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    Queue::fake();
    $this->actingAs(User::factory()->create());
    Image::create(['filename' => 'missing.jpg', 'title' => 'Missing media']);
    $photo = Image::create(['filename' => 'sea.jpg', 'title' => 'Blue sea', 'alt_text' => 'Waves below cliffs']);
    $media = $photo->addMedia(UploadedFile::fake()->image('sea.jpg'))->toMediaCollection('images', 'public');
    $media->markAsConversionGenerated('medium');

    $page = visit(route('admin.blog-posts.create', absolute: false))
        ->type('#title', 'Coastal walk')->type('#summary', 'Dover')->click('#draft')
        ->type('#body [contenteditable="true"]', 'Along the cliffs')
        ->click('[aria-label="Insert image"]')
        ->assertSee('Blue sea')->assertDontSee('Missing media')
        ->type('[aria-label="Search photos"]', 'trees')->click('Search')
        ->assertSee('No matching photos.')
        ->type('[aria-label="Search photos"]', 'sea')->click('Search')
        ->click('Blue sea')
        ->assertMissing('[role="dialog"]')
        ->click('Save draft')->assertSee('Coastal walk');

    $post = BlogPost::query()->sole();
    expect($post->body)->toContain('Along the cliffs', '![Waves below cliffs]('.$media->getFullUrl('medium').')')->not->toContain('<img');

    $page->click('Coastal walk')->assertVisible('#body [contenteditable="true"]')
        ->assertVisible('#body img')->assertSee('Along the cliffs')
        ->click('Save changes')->assertSee('Coastal walk')->assertNoJavaScriptErrors();
    $this->assertDatabaseHas(BlogPost::class, ['id' => $post->id, 'body' => $post->body]);
});

it('paginates available photos and inserts a title as fallback alt text on edit', function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    Queue::fake();
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create(['body' => 'Existing text']);
    foreach (range(1, 7) as $number) {
        $photo = Image::create(['filename' => "$number.jpg", 'title' => "Landscape $number"]);
        $photo->addMedia(UploadedFile::fake()->image("$number.jpg"))->toMediaCollection('images', 'public');
    }

    visit(route('admin.blog-posts.edit', $post, false))
        ->click('[aria-label="Insert image"]')
        ->assertSee('Landscape 1')->click('Next')
        ->click('Landscape 7')
        ->click('Save changes')->assertSee($post->title)->assertNoJavaScriptErrors();

    expect($post->refresh()->body)->toContain('![Landscape 7](', 'Existing text');
});

it('inserts a photo alongside Markdown that needs the source editor', function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    Queue::fake();
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->create(['body' => "~~~text\nField notes\n~~~"]);
    $photo = Image::create(['filename' => 'hills.jpg', 'title' => 'Green hills']);
    $media = $photo->addMedia(UploadedFile::fake()->image('hills.jpg'))->toMediaCollection('images', 'public');

    visit(route('admin.blog-posts.edit', $post, false))
        ->type('textarea#body', "~~~text\nField notes\n~~~\n\n")
        ->click('Insert image')->click('Green hills')
        ->click('Save changes')->assertSee($post->title)->assertNoJavaScriptErrors();

    $this->assertDatabaseHas(BlogPost::class, [
        'id' => $post->id,
        'body' => $post->body."\n\n![Green hills](".$media->getFullUrl().')',
    ]);
});
