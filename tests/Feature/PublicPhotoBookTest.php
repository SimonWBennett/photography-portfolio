<?php

use App\Models\Image;
use App\Models\PhotoBook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the selected cover and the remaining attached photographs to guests', function () {
    Storage::fake('public');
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
        $image->addMedia(UploadedFile::fake()->image($image->filename))->toMediaCollection('images', 'public');
    }

    $firstMedia = $first->getFirstMedia('images');
    $firstMedia->markAsConversionGenerated('medium');

    $photoBook = PhotoBook::create([
        'title' => 'Coast and Country',
        'slug' => 'coast-and-country',
        'description' => 'Photographs from the coast and beyond.',
        'cover_image_id' => $cover->id,
    ]);
    $photoBook->images()->attach([$last->id, $cover->id, $first->id, $deleted->id]);
    $deleted->delete();

    $this->get('/photo-book/coast-and-country')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('photobooks/show')
            ->where('title', $photoBook->title)
            ->where('description', $photoBook->description)
            ->has('images', 2)
            ->where('cover.slug', $cover->slug)
            ->where('cover.url', $cover->getFirstMedia('images')->getFullUrl())
            ->where('cover.original_url', $cover->getFirstMedia('images')->getFullUrl())
            ->where('cover.alt', $cover->alt_text)
            ->where('cover.caption', $cover->caption)
            ->where('images.0.slug', $first->slug)
            ->where('images.0.url', $firstMedia->getFullUrl('medium'))
            ->where('images.0.original_url', $firstMedia->getFullUrl())
            ->where('images.0.alt', $first->title)
            ->where('images.1.slug', $last->slug)
            ->missing('images.0.id'));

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
    ]);
    $photoBook->delete();

    $this->get('/photo-book/removed')->assertNotFound();
    $this->get('/photo-book/unknown')->assertNotFound();
});
