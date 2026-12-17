<?php

use App\Models\BlogPost;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('uses the small WebP for library images once available and leaves links and external images intact', function () {
    Storage::fake('photographs');
    Queue::fake();
    $image = Image::create(['title' => 'Swaledale', 'filename' => 'dale.jpg']);
    $media = $image->addMedia(UploadedFile::fake()->image('dale.jpg'))->toMediaCollection('images', 'photographs');
    $media->markAsConversionGenerated('medium');
    $preview = route('photographs.show', [$image->id, 'medium']);
    $original = '/storage/'.$media->getPathRelativeToRoot();
    $external = 'https://example.com'.$original;
    $post = BlogPost::factory()->create([
        'published_at' => now()->subDay(),
        'body' => "![Hills]($preview)\n\n![Valley]($original)\n\n[Full size]($preview)\n\n![Elsewhere]($external)",
    ]);

    $this->withoutVite()->get(route('blog.show', $post))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bodyHtml', fn (string $html): bool => str_contains($html, 'src="'.$preview.'"')));

    $media->markAsConversionGenerated('small');
    $small = route('photographs.show', [$image->id, 'small']);

    $this->get(route('blog.show', $post))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bodyHtml', function (string $html) use ($small, $external): bool {
                expect(substr_count($html, 'src="'.$small.'"'))->toBe(2);
                expect($html)->toContain('/small', 'alt="Hills"', 'href="'.$small.'"', 'src="'.$external.'"');

                return true;
            }));
});

it('lists only published posts newest first without their bodies', function () {
    $this->travelTo('2030-02-15 12:00:00');
    $latest = BlogPost::factory()->create(['published_at' => now()]);
    $older = BlogPost::factory()->create(['published_at' => now()->subDay()]);
    BlogPost::factory()->create();
    BlogPost::factory()->create(['published_at' => now()->addSecond()]);
    BlogPost::factory()->trashed()->create(['published_at' => now()->subHour()]);

    $this->withoutVite()->get(route('blog.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('blog/index')
            ->has('posts', 2)
            ->where('posts.0.slug', $latest->slug)
            ->where('posts.0.title', $latest->title)
            ->where('posts.0.summary', $latest->summary)
            ->where('posts.0.published_at', '2030-02-15T12:00:00.000000Z')
            ->where('posts.1.slug', $older->slug)
            ->missing('posts.0.body')
            ->missing('posts.0.bodyHtml'));
});

it('returns 404 for direct links to unavailable posts', function (string $state) {
    $this->travelTo('2030-02-15 12:00:00');
    $post = match ($state) {
        'draft' => BlogPost::factory()->create(),
        'scheduled' => BlogPost::factory()->create(['published_at' => now()->addSecond()]),
        'deleted' => BlogPost::factory()->trashed()->create(['published_at' => now()->subDay()]),
    };

    $this->get(route('blog.show', $post))->assertNotFound();
})->with(['draft', 'scheduled', 'deleted']);

it('renders Markdown at publication time and removes raw HTML and unsafe link targets', function () {
    $this->travelTo('2030-02-15 12:00:00');
    $post = BlogPost::factory()->create([
        'published_at' => now(),
        'body' => <<<'MD'
            ## The valley

            **Mist** over [the hills](https://example.com/hills).

            ![Swaledale](/storage/valley.webp)

            <em>Raw text</em> [unsafe](javascript:alert(1))

            <script>alert(2)</script>
            MD,
    ]);

    $this->withoutVite()->get(route('blog.show', $post))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('blog/show')
            ->where('title', $post->title)
            ->where('summary', $post->summary)
            ->missing('body')
            ->where('bodyHtml', function (string $html): bool {
                expect($html)->toContain('<h2>The valley</h2>', '<strong>Mist</strong>', 'href="https://example.com/hills"', 'src="/storage/valley.webp"', 'alt="Swaledale"', 'Raw text')
                    ->not->toContain('<em>', '&lt;em&gt;', '<script', 'alert(2)', 'javascript:');

                return true;
            }));
});
