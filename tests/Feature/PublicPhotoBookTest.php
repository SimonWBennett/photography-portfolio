<?php

use App\Models\Image;
use App\Models\PhotoBook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the selected cover and the remaining attached photographs to guests', function () {
    Storage::fake('photographs');
    Queue::fake();

    $first = Image::create(['filename' => 'first.jpg', 'title' => 'First']);
    $cover = Image::create([
        'filename' => 'coast.jpg',
        'title' => 'Coast',
        'alt_text' => 'Cliffs above the sea',
        'caption' => 'The coast at sunrise',
    ]);
    $last = Image::create(['filename' => 'last.jpg', 'title' => 'Last', 'sort_order' => 1]);
    $deleted = Image::create(['filename' => 'deleted.jpg', 'title' => 'Deleted']);
    $unattached = Image::create(['filename' => 'unattached.jpg', 'title' => 'Unattached']);

    foreach ([$first, $cover, $last, $deleted, $unattached] as $image) {
        $image->addMedia(UploadedFile::fake()->image($image->filename))->toMediaCollection('images', 'photographs');
    }

    $firstMedia = $first->getFirstMedia('images');
    $firstMedia->markAsConversionGenerated('medium');

    $photoBook = PhotoBook::create([
        'title' => 'Coast and Country',
        'slug' => 'coast-and-country',
        'description' => 'Photographs from the coast and beyond.',
        'published' => true,
        'cover_image_id' => $cover->id,
    ]);
    $photoBook->images()->attach([$last->id, $cover->id, $first->id, $deleted->id]);
    $missing = Image::create(['title' => 'No media', 'filename' => 'missing.jpg']);
    $photoBook->images()->attach($missing);
    $deleted->delete();

    $this->get('/photo-books')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('photobooks/index')
            ->has('photoBooks', 1)
            ->where('photoBooks.0.slug', $photoBook->slug)
            ->where('photoBooks.0.title', $photoBook->title)
            ->where('photoBooks.0.description', $photoBook->description)
            ->where('photoBooks.0.cover_url', null)
            ->where('photoBooks.0.cover_alt', $cover->alt_text)
            ->missing('photoBooks.0.id'));

    $this->get('/photo-book/coast-and-country')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('photobooks/show')
            ->where('title', $photoBook->title)
            ->where('description', $photoBook->description)
            ->has('images', 2)
            ->where('cover.slug', $cover->slug)
            ->where('cover.url', asset('unavailable.svg'))
            ->missing('cover.original_url')
            ->where('cover.alt', $cover->alt_text)
            ->where('cover.caption', $cover->caption)
            ->where('images.0.slug', $first->slug)
            ->where('images.0.url', route('photographs.show', [$first->id, 'medium']))
            ->missing('images.0.original_url')
            ->where('images.0.alt', $first->title)
            ->where('images.1.slug', $last->slug)
            ->missing('images.0.id'));

    config(['collection-limits.public_page_size' => 1]);
    $hydrated = [];
    Image::retrieved(function (Image $image) use (&$hydrated) {
        $hydrated[] = $image->slug;
    });
    $this->get('/photo-book/coast-and-country?page=last&per_page=999')->assertInertia(fn (Assert $page) => $page
        ->where('pagination.current_page', 2)->where('pagination.total', 2)->has('images', 1)
        ->where('images.0.slug', $last->slug)->where('cover.slug', $cover->slug));
    expect($hydrated)->toBe([$cover->slug, $last->slug]);
    config(['collection-limits.public_page_size' => 24]);

    $firstMedia->markAsConversionGenerated('large');
    $firstMedia->markAsConversionGenerated('small');
    $this->get('https://portfolio.test/photo-book/coast-and-country')->assertInertia(fn (Assert $page) => $page
        ->where('images.0.srcset', fn (string $srcset) => collect(explode(', ', $srcset))
            ->every(fn (string $source) => str_starts_with($source, 'https://portfolio.test/photographs/')))
        ->where('images.0.url', route('photographs.show', [$first->id, 'small']))
        ->where('images.0.lightbox_url', route('photographs.show', [$first->id, 'large']))
        ->where('images.0.srcset', route('photographs.show', [$first->id, 'small']).' 640w, '.route('photographs.show', [$first->id, 'medium']).' 1280w, '.route('photographs.show', [$first->id, 'large']).' 1920w')
        ->where('images.1.lightbox_url', asset('unavailable.svg')));

    $photoBook->update(['cover_image_id' => $missing->id]);
    $this->get('/photo-books')->assertInertia(fn (Assert $page) => $page
        ->where('photoBooks.0.cover_url', null)
        ->where('photoBooks.0.cover_srcset', null));
    $this->get('/photo-book/coast-and-country')->assertInertia(fn (Assert $page) => $page
        ->where('cover', null)
        ->has('images', 3));

    $photoBook->update(['cover_image_id' => $unattached->id]);

    $this->get('/photo-book/coast-and-country')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cover', null)
            ->has('images', 3));
});

it('returns not found for missing and deleted photobook slugs', function () {
    $photoBook = PhotoBook::create([
        'title' => 'Removed',
        'slug' => 'removed',
        'description' => 'Removed photobook.',
        'published' => true,
    ]);
    $photoBook->delete();

    $this->get('/photo-book/removed')->assertNotFound();
    $this->get('/photo-book/unknown')->assertNotFound();
    $this->get('/photo-books')->assertInertia(fn (Assert $page) => $page->has('photoBooks', 0));
});

it('lets an admin publish and unpublish a photobook', function () {
    $data = ['title' => 'New Book', 'description' => 'A new collection.', 'image_slugs' => []];

    $this->actingAsAdmin()->post(route('admin.photo-books.store'), $data)
        ->assertRedirectToRoute('admin.photo-books.index');

    $book = PhotoBook::query()->sole();
    $showUrl = route('photo-books.show', $book->slug);
    $updateUrl = route('admin.photo-books.update', $book->slug);
    expect($book->published)->toBeFalse();
    $this->get($showUrl)->assertNotFound();
    $this->get('/photo-books')->assertInertia(fn (Assert $page) => $page->has('photoBooks', 0));

    $this->put($updateUrl, $data + ['published' => true])
        ->assertRedirectToRoute('admin.photo-books.index');
    $this->get($showUrl)->assertOk();
    $this->get('/photo-books')->assertInertia(fn (Assert $page) => $page->has('photoBooks', 1));

    $this->put($updateUrl, $data + ['published' => false])
        ->assertRedirectToRoute('admin.photo-books.index');
    $this->get($showUrl)->assertNotFound();
    $this->get('/photo-books')->assertInertia(fn (Assert $page) => $page->has('photoBooks', 0));
});
