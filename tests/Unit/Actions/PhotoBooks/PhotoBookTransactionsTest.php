<?php

use App\Actions\PhotoBooks\SavePhotoBookAction;
use App\Actions\PhotoBooks\UpdatePhotoBookAction;
use App\Models\Image;
use App\Models\PhotoBook;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('leaves no book behind when attaching its first cover fails', function () {
    $new = Image::create(['title' => 'New', 'filename' => 'new.jpg']);
    DB::statement("CREATE TRIGGER reject_attachment BEFORE INSERT ON image_photo_book BEGIN SELECT RAISE(ABORT, 'attachment failed'); END");

    expect(fn () => app(SavePhotoBookAction::class)->handle([
        'title' => 'New collection', 'slug' => 'new-collection', 'description' => 'New views', 'published' => true,
        'image_slugs' => [$new->slug], 'cover_image_slug' => $new->slug,
    ]))->toThrow(QueryException::class, 'attachment failed');

    $this->assertDatabaseEmpty('photo_books');
    $this->assertDatabaseEmpty('image_photo_book');
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('restores the previous cover and publication state when an attachment fails after detaching the old image', function () {
    $old = Image::create(['title' => 'Old', 'filename' => 'old.jpg']);
    $new = Image::create(['title' => 'New', 'filename' => 'new.jpg']);
    $book = PhotoBook::create([
        'title' => 'Original', 'slug' => 'original', 'description' => 'Old views',
        'cover_image_id' => $old->id, 'published' => false,
    ]);
    $book->images()->attach($old);
    $data = [
        'title' => 'New collection', 'description' => 'New views', 'published' => true,
        'image_slugs' => [$new->slug], 'cover_image_slug' => $new->slug,
    ];
    DB::statement("CREATE TRIGGER reject_attachment BEFORE INSERT ON image_photo_book BEGIN SELECT RAISE(ABORT, 'attachment failed'); END");

    expect(fn () => app(UpdatePhotoBookAction::class)->handle($book, $data))
        ->toThrow(QueryException::class, 'attachment failed');

    expect($book->refresh()->title)->toBe('Original')->and($book->description)->toBe('Old views')
        ->and($book->published)->toBeFalse()->and($book->cover_image_id)->toBe($old->id)
        ->and($book->images()->sole()->id)->toBe($old->id);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('preserves a newer image selection and publication decision when a restricted edit arrives late', function () {
    $old = Image::create(['title' => 'Old', 'filename' => 'old.jpg']);
    $new = Image::create(['title' => 'New', 'filename' => 'new.jpg']);
    $book = PhotoBook::create([
        'title' => 'Original', 'slug' => 'original', 'description' => 'Old views',
        'cover_image_id' => $old->id, 'published' => false,
    ]);
    $book->images()->attach($old);
    $stale = $book->fresh();
    $update = app(UpdatePhotoBookAction::class);
    $update->handle($book, [
        'title' => 'Original', 'description' => 'Old views', 'published' => true,
        'image_slugs' => [$new->slug], 'cover_image_slug' => $new->slug,
    ]);

    $update->handle($stale, [
        'title' => 'Renamed', 'description' => 'Updated text',
        'image_slugs' => [$old->slug], 'cover_image_slug' => $old->slug,
    ], canSelectImages: false);

    expect($book->refresh()->title)->toBe('Renamed')->and($book->published)->toBeTrue()
        ->and($book->cover_image_id)->toBe($new->id)->and($book->images()->sole()->id)->toBe($new->id);
});
