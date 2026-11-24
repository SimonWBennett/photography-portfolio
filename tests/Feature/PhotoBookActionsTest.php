<?php

use App\Actions\PhotoBooks\GetPhotoBookAction;
use App\Actions\PhotoBooks\GetPhotoBooksAction;
use App\Actions\PhotoBooks\SavePhotoBookAction;
use App\Actions\PhotoBooks\UpdatePhotoBookAction;
use App\Models\Image;
use App\Models\PhotoBook;
use Illuminate\Validation\ValidationException;

it('reports a duplicate slug when the save action is called directly', function () {
    $save = app(SavePhotoBookAction::class);
    $data = ['title' => 'Original', 'slug' => 'album', 'description' => 'Description', 'image_ids' => []];
    $save->handle($data);

    expect(fn () => $save->handle(array_replace($data, ['title' => 'Second book'])))
        ->toThrow(ValidationException::class, 'A photo book already uses the slug generated from this title.');

    expect(PhotoBook::query()->sole()->title)->toBe('Original');
});

it('rejects invalid selections in the write actions and preserves the existing book', function () {
    $selected = Image::create(['filename' => 'selected.jpg', 'title' => 'Selected']);
    $unselected = Image::create(['filename' => 'unselected.jpg', 'title' => 'Unselected']);
    $deleted = Image::create(['filename' => 'deleted.jpg', 'title' => 'Deleted']);
    $deleted->delete();

    $save = app(SavePhotoBookAction::class);
    $update = app(UpdatePhotoBookAction::class);
    $save->handle([
        'title' => 'Original', 'slug' => 'original', 'description' => 'Description',
        'image_ids' => [(string) $selected->id], 'cover_image_id' => (string) $selected->id,
    ]);
    $book = PhotoBook::query()->sole();

    foreach ([
        [['first' => $selected->id], null],
        [[$selected->id, (string) $selected->id], null],
        [[true], null],
        [[$selected->id], $unselected->id],
        [[$selected->id], true],
        [[$deleted->id], $deleted->id],
        [[max($selected->id, $unselected->id, $deleted->id) + 1], null],
    ] as [$ids, $cover]) {
        $data = ['title' => 'Changed', 'description' => 'New description', 'image_ids' => $ids, 'cover_image_id' => $cover];

        expect(fn () => $save->handle($data + ['slug' => 'new']))->toThrow(ValidationException::class)
            ->and(fn () => $update->handle($book->slug, $data))->toThrow(ValidationException::class);
    }

    expect(PhotoBook::query()->count())->toBe(1)
        ->and($book->refresh()->title)->toBe('Original')
        ->and($book->description)->toBe('Description')
        ->and($book->cover_image_id)->toBe($selected->id)
        ->and($book->images()->sole()->is($selected))->toBeTrue();
});

it('ignores covers outside the book and excludes soft-deleted images from both read actions', function () {
    $cover = Image::create(['filename' => 'cover.jpg', 'title' => 'Cover title']);
    $book = PhotoBook::create([
        'title' => 'Album', 'slug' => 'album', 'description' => 'Description', 'cover_image_id' => $cover->id,
    ]);
    $get = app(GetPhotoBookAction::class);
    $list = app(GetPhotoBooksAction::class);

    expect($get->handle($book->slug)['cover_image_id'])->toBeNull()
        ->and($list->handle()[0]['cover_alt'])->toBeNull();

    $book->images()->attach($cover);
    expect($get->handle($book->slug)['cover_image_id'])->toBe($cover->id)
        ->and($list->handle()[0]['cover_alt'])->toBe('Cover title');

    $cover->delete();
    expect($get->handle($book->slug)['cover_image_id'])->toBeNull()
        ->and($get->handle($book->slug)['image_ids'])->toBe([])
        ->and($list->handle()[0]['cover_alt'])->toBeNull()
        ->and($list->handle()[0]['images_count'])->toBe(0);
});

it('uses the original cover URL until a thumbnail is available', function () {
    $cover = Image::create(['filename' => 'cover.jpg', 'title' => 'Cover title']);
    $book = PhotoBook::create([
        'title' => 'Album', 'slug' => 'album', 'description' => 'Description', 'cover_image_id' => $cover->id,
    ]);
    $book->images()->attach($cover);
    $media = $cover->media()->create([
        'collection_name' => 'images',
        'name' => 'cover',
        'file_name' => 'cover.jpg',
        'mime_type' => 'image/jpeg',
        'disk' => 'public',
        'conversions_disk' => 'public',
        'size' => 100,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);

    $list = app(GetPhotoBooksAction::class);
    expect($list->handle()[0]['cover_url'])->toBe($media->getFullUrl());

    $media->markAsConversionGenerated('thumbnail');
    expect($list->handle()[0]['cover_url'])->toBe($media->getFullUrl('thumbnail'));
});
