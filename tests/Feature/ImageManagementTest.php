<?php

use App\Actions\Images\ImageUploadAction;
use App\Enums\ImageStatus;
use App\Events\ImageStatusUpdated;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Events\JobQueueing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->image = Image::create([
        'filename' => 'photo.jpg',
        'title' => 'Sunset',
        'alt_text' => 'Sunset over the sea',
        'caption' => 'An evening by the coast',
    ]);
});

it('loads the upload screen without an existing image', function () {
    $this->actingAsAdmin()
        ->get(route('admin.photos.upload'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/photos/upload')
            ->missing('image'));
});

it('opens the last index page only when requested', function () {
    foreach (range(1, 6) as $id) {
        Image::create(['title' => "Photo $id", 'filename' => "$id.jpg"]);
    }
    $this->actingAsAdmin()
        ->get(route('admin.photos.index', ['page' => 'last']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/photos/index')
            ->where('images.meta.current_page', 2)->where('images.data.0.slug', 'photo-6'));

    $this->get(route('admin.photos.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('images.meta.current_page', 1)->has('images.data', 6));
});

it('loads the edit screen with existing image data', function () {
    $media = $this->image->media()->create([
        'collection_name' => 'images',
        'name' => 'photo',
        'file_name' => 'photo.jpg',
        'mime_type' => 'image/jpeg',
        'disk' => 'photographs',
        'size' => 100,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);

    $this->actingAsAdmin()
        ->get(route('admin.photos.edit', $this->image))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/photos/edit')
            ->where('image.slug', $this->image->slug)
            ->missing('image.id')
            ->where('image.title', 'Sunset')
            ->where('image.alt_text', 'Sunset over the sea')
            ->where('image.caption', 'An evening by the coast')
            ->where('image.url', null)->where('image.original_url', $media->getFullUrl()));
});

it('soft deletes an image and excludes it from the index', function () {
    $this->actingAsAdmin()
        ->delete(route('admin.photos.delete', $this->image))
        ->assertRedirect(route('admin.photos.index'));

    $this->assertSoftDeleted('images', ['id' => $this->image->id]);

    $this->get(route('admin.photos.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/photos/index')->has('images.data', 0));

    $this->get(route('admin.photos.edit', $this->image))->assertNotFound();
    $this->delete(route('admin.photos.delete', $this->image))->assertNotFound();
});

it('returns not found for unknown slugs and legacy numeric IDs', function () {
    $this->actingAsAdmin();

    $this->get(route('admin.photos.edit', 'unknown-photo'))->assertNotFound();
    $this->get(route('admin.photos.edit', $this->image->id))->assertNotFound();
    $this->put(route('admin.photos.update', $this->image->id), ['title' => 'Changed'])->assertNotFound();
    $this->delete(route('admin.photos.delete', $this->image->id))->assertNotFound();
});

it('gives existing images unique slugs, including soft-deleted images', function () {
    $migration = require database_path('migrations/2026_12_14_000000_add_slug_to_images_table.php');
    $migration->down();

    $duplicateId = DB::table('images')->insertGetId([
        'filename' => 'duplicate.jpg',
        'title' => $this->image->title,
        'deleted_at' => now(),
    ]);
    $fallbackId = DB::table('images')->insertGetId(['filename' => 'untitled.jpg', 'title' => '!!!']);

    $migration->up();

    $original = $this->image->fresh();
    $duplicate = Image::withTrashed()->findOrFail($duplicateId);
    $fallback = Image::findOrFail($fallbackId);
    expect($original->slug)->toBe('sunset')
        ->and($duplicate->slug)->toBe('sunset-2')
        ->and($duplicate->trashed())->toBeTrue()
        ->and($fallback->slug)->toBe('photo');
});

it('requires authentication to edit or delete images', function () {
    $this->get(route('admin.photos.edit', $this->image))->assertRedirect(route('login'));
    $this->delete(route('admin.photos.delete', $this->image))->assertRedirect(route('login'));

    $this->assertNotSoftDeleted('images', ['id' => $this->image->id]);
});

it('saves metadata without requiring or replacing the photo', function () {
    Storage::fake('photographs');
    Queue::fake();
    $media = $this->image->addMedia(UploadedFile::fake()->image('original.jpg'))
        ->toMediaCollection('images', 'photographs');
    $this->image->update(['status' => ImageStatus::COMPLETE]);

    $oldEditUrl = route('admin.photos.edit', $this->image);
    $this->actingAsAdmin()
        ->put(route('admin.photos.update', $this->image), [
            'title' => 'Updated sunset',
            'alt_text' => '',
            'caption' => 'Updated caption',
        ])->assertRedirect(route('admin.photos.index'));

    $image = $this->image->fresh();
    expect($image->title)->toBe('Updated sunset')
        ->and($image->alt_text)->toBeNull()
        ->and($image->caption)->toBe('Updated caption')
        ->and($image->slug)->toBe('updated-sunset')
        ->and($image->filename)->toBe('photo.jpg')
        ->and($image->status)->toBe(ImageStatus::COMPLETE)
        ->and($image->getFirstMedia('images')->id)->toBe($media->id);
    Storage::disk('photographs')->assertExists($media->getPathRelativeToRoot());
    expect(Image::count())->toBe(1);

    $this->get($oldEditUrl)->assertNotFound();
    $this->get(route('admin.photos.edit', $image))->assertOk();
});

it('replaces the photo on the existing record using a spoofed put request', function () {
    Storage::fake('local');
    Storage::fake('photographs');
    Queue::fake();
    $media = $this->image->addMedia(UploadedFile::fake()->image('original.jpg'))
        ->toMediaCollection('images', 'photographs');
    $this->image->update(['status' => ImageStatus::COMPLETE]);

    $this->actingAsAdmin()
        ->post(route('admin.photos.update', $this->image), [
            '_method' => 'put',
            'image' => UploadedFile::fake()->image('replacement.jpeg'),
            'title' => 'New photo',
            'alt_text' => 'New alternative text',
            'caption' => 'New caption',
        ])->assertRedirect(route('admin.photos.index'));

    $image = $this->image->fresh();
    $replacement = $image->getFirstMedia('images');
    expect(Image::count())->toBe(1)
        ->and($image->title)->toBe('New photo')
        ->and($image->alt_text)->toBe('New alternative text')
        ->and($image->caption)->toBe('New caption')
        ->and($image->slug)->toBe('new-photo')
        ->and($image->filename)->toEndWith('.jpg')
        ->and($image->status)->toBe(ImageStatus::STAGED)
        ->and($image->media)->toHaveCount(1)
        ->and($replacement->id)->not->toBe($media->id);
    Storage::disk('photographs')->assertExists($replacement->getPathRelativeToRoot());
    Storage::disk('photographs')->assertMissing($media->getPathRelativeToRoot());
});

it('rejects invalid edits without changing the image', function (array $values, string $field) {
    $this->actingAsAdmin()
        ->put(route('admin.photos.update', $this->image), $values)
        ->assertSessionHasErrors($field);

    expect($this->image->fresh()->title)->toBe('Sunset');
})->with([
    'missing title' => [[], 'title'],
    'long title' => [['title' => str_repeat('a', 256)], 'title'],
    'invalid photo' => [['title' => 'Updated', 'image' => UploadedFile::fake()->create('file.pdf')], 'image'],
    'PNG photo' => [['title' => 'Updated', 'image' => UploadedFile::fake()->image('photo.png')], 'image'],
    'oversized photo' => [['title' => 'Updated', 'image' => UploadedFile::fake()->image('large.jpg')->size(25601)], 'image'],
]);

it('uses the photobook slug rules on uploads and edits', function () {
    Storage::fake('local');
    Storage::fake('photographs');
    Queue::fake();

    $this->actingAsAdmin()
        ->post(route('admin.photos.store'), [
            'title' => 'Coast & Hills @ Dawn',
            'slug' => 'client-supplied',
            'image' => UploadedFile::fake()->image('coast.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect();

    $coast = Image::where('slug', 'coast-and-hills-at-dawn')->sole();

    $this->put(route('admin.photos.update', $coast), [
        'title' => 'Coast and Hills at Dawn',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->put(route('admin.photos.update', $this->image), [
        'title' => 'Coast & Hills @ Dawn',
    ])->assertSessionHasErrors('slug');

    $coast->delete();
    $this->post(route('admin.photos.store'), [
        'title' => 'Coast and Hills at Dawn',
        'image' => UploadedFile::fake()->image('duplicate.jpg'),
    ])->assertSessionHasErrors('slug');

    $this->put(route('admin.photos.update', $this->image), [
        'title' => '!!!',
    ])->assertSessionHasErrors('slug');

    expect($this->image->fresh()->title)->toBe('Sunset')
        ->and($this->image->fresh()->slug)->toBe('sunset');
});

it('requires authentication and an existing active image to save edits', function () {
    $this->put(route('admin.photos.update', $this->image), ['title' => 'Changed'])
        ->assertRedirect(route('login'));
    expect($this->image->fresh()->title)->toBe('Sunset');

    $this->actingAsAdmin()
        ->put(route('admin.photos.update', 99999), ['title' => 'Changed'])
        ->assertNotFound();

    $this->image->delete();
    $this->put(route('admin.photos.update', $this->image), ['title' => 'Changed'])
        ->assertNotFound();
});

it('soft deletes only the selected images and keeps their media', function () {
    Storage::fake('photographs');
    Queue::fake();
    $media = $this->image->addMedia(UploadedFile::fake()->image('photo.jpg'))
        ->toMediaCollection('images', 'photographs');
    $selected = Image::create(['filename' => 'selected.jpg', 'title' => 'Selected']);
    $unselected = Image::create(['filename' => 'unselected.jpg', 'title' => 'Unselected']);

    $this->actingAsAdmin()
        ->delete(route('admin.photos.deleteSelected'), [
            'slugs' => [$this->image->slug, $selected->slug],
        ])->assertRedirect(route('admin.photos.index'));

    $this->assertSoftDeleted('images', ['id' => $this->image->id]);
    $this->assertSoftDeleted('images', ['id' => $selected->id]);
    $this->assertNotSoftDeleted('images', ['id' => $unselected->id]);
    $this->assertDatabaseHas('media', ['id' => $media->id]);
    Storage::disk('photographs')->assertExists($media->getPathRelativeToRoot());

    $this->get(route('admin.photos.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/photos/index')
            ->has('images.data', 1)
            ->where('images.data.0.slug', $unselected->slug)
            ->missing('images.data.0.id'));
});

it('rejects invalid bulk deletion before deleting any images', function (array $slugs) {
    $this->actingAsAdmin()
        ->delete(route('admin.photos.deleteSelected'), [
            'slugs' => [...$slugs, ...($slugs === [] ? [] : [$this->image->slug])],
        ])->assertSessionHasErrors();

    $this->assertNotSoftDeleted('images', ['id' => $this->image->id]);
})->with([
    'empty selection' => [[]],
    'missing image' => [['unknown-photo']],
    'invalid slug' => [[99999]],
]);

it('requires authentication to delete selected images', function () {
    $this->delete(route('admin.photos.deleteSelected'), ['slugs' => [$this->image->slug]])
        ->assertRedirect(route('login'));

    $this->assertNotSoftDeleted('images', ['id' => $this->image->id]);
});

it('accepts JPEG uploads', function (string $filename) {
    Storage::fake('local');
    Storage::fake('photographs');
    Queue::fake();

    $this->actingAsAdmin()
        ->post(route('admin.photos.store'), [
            'title' => 'JPEG upload',
            'image' => UploadedFile::fake()->image($filename),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.photos.index', ['page' => 'last']));

    $image = Image::where('title', 'JPEG upload')->sole();
    expect($image->slug)->toBe('jpeg-upload')
        ->and($image->getFirstMedia('images')->mime_type)->toBe('image/jpeg');

    $this->get(route('admin.photos.index', ['page' => 'last']))
        ->assertInertia(fn (Assert $page) => $page
            ->hasFlash('toast', [
                'type' => 'success',
                'message' => 'JPEG upload saved successfully',
            ]));
})->with(['photo.jpg', 'photo.jpeg']);

it('accepts JPEG uploads and replacements up to 25 MB', function () {
    Storage::fake('local');
    Storage::fake('photographs');
    Queue::fake();

    // Use real file bytes so Media Library's size check is exercised too.
    $largeImage = function (string $name): UploadedFile {
        $file = UploadedFile::fake()->image($name)->size(25600);
        $handle = fopen($file->getPathname(), 'c+b');
        ftruncate($handle, 25 * 1024 * 1024);
        fclose($handle);

        return $file;
    };

    $this->actingAsAdmin()
        ->post(route('admin.photos.store'), [
            'title' => 'Large upload',
            'image' => $largeImage('large.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.photos.index', ['page' => 'last']));

    $this->travel(60)->seconds();
    $this->post(route('admin.photos.update', $this->image), [
        '_method' => 'put',
        'title' => 'Large replacement',
        'image' => $largeImage('replacement.jpg'),
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.photos.index'));
});

it('rejects JPEG uploads larger than 25 MB', function () {
    $this->actingAsAdmin()
        ->post(route('admin.photos.store'), [
            'title' => 'Oversized upload',
            'image' => UploadedFile::fake()->image('large.jpg')->size(25601),
        ])->assertSessionHasErrors('image');

    expect(Image::count())->toBe(1);
});

it('rejects PNG uploads even when renamed as JPEG', function (bool $rename) {
    $png = UploadedFile::fake()->image('photo.png');
    $file = $png;
    if ($rename) {
        $file = new UploadedFile($png->getPathname(), 'photo.jpg', 'image/jpeg', null, true);
    }

    $this->actingAsAdmin()
        ->post(route('admin.photos.store'), [
            'title' => 'PNG upload',
            'image' => $file,
        ])->assertSessionHasErrors('image');

    expect(Image::count())->toBe(1);
})->with([false, true]);

it('accepts JPEG uploads and replacements declared as image/jpg', function () {
    Storage::fake('local');
    Storage::fake('photographs');
    Queue::fake();
    $jpeg = UploadedFile::fake()->image('photo.jpg');
    $file = new UploadedFile($jpeg->getPathname(), 'photo.jpg', 'image/jpg', null, true);

    $this->actingAsAdmin()
        ->post(route('admin.photos.store'), [
            'title' => 'JPG upload',
            'image' => $file,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.photos.index', ['page' => 'last']));

    $this->travel(60)->seconds();
    $replacement = UploadedFile::fake()->image('replacement.jpg');
    $this->post(route('admin.photos.update', $this->image), [
        '_method' => 'put',
        'title' => 'JPG replacement',
        'image' => new UploadedFile($replacement->getPathname(), 'replacement.jpg', 'image/jpg', null, true),
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.photos.index'));

    expect($this->image->fresh()->title)->toBe('JPG replacement');
});

it('writes every required WebP and broadcasts completion with the sync queue', function () {
    Storage::fake('photographs');
    Event::fake([ImageStatusUpdated::class]);
    config(['media-library.queue_connection_name' => 'sync']);
    $image = app(ImageUploadAction::class)->stageImageFile(UploadedFile::fake()->image('wide.jpg', 2000, 1000), 'Wide');
    $media = $image->fresh()->getFirstMedia('images');
    foreach (Image::CONVERSIONS as $name => $width) {
        expect($media->hasGeneratedConversion($name))->toBeTrue();
        $size = getimagesize($media->getPath($name));
        expect($size[0])->toBe($width)->and($size['mime'])->toBe('image/webp');
    }
    expect($image->fresh()->status)->toBe(ImageStatus::COMPLETE);
    Event::assertDispatched(ImageStatusUpdated::class, fn ($event) => $event->status === ImageStatus::COMPLETE);
});

it('keeps the committed upload and reports failure if the queue cannot start', function () {
    Exceptions::fake();
    Storage::fake('photographs');
    config(['media-library.queue_connection_name' => 'database']);
    Event::fake([ImageStatusUpdated::class]);
    Event::listen(JobQueueing::class, function () {
        throw new RuntimeException('Queue unavailable');
    });
    $image = app(ImageUploadAction::class)->stageImageFile(UploadedFile::fake()->image('saved.jpg'), 'Saved');
    Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Queue unavailable');
    expect($image->fresh()->status)->toBe(ImageStatus::FAILED);
    Event::assertDispatched(ImageStatusUpdated::class, fn ($event) => $event->status === ImageStatus::FAILED);
    Storage::disk('photographs')->assertExists($image->getFirstMedia('images')->getPathRelativeToRoot());
});

it('retains the committed photo when both queueing and the failure broadcast fail', function () {
    Exceptions::fake();
    Storage::fake('photographs');
    config(['media-library.queue_connection_name' => 'database']);
    Event::listen(JobQueueing::class, fn () => throw new RuntimeException('Queue unavailable'));
    Event::listen(ImageStatusUpdated::class, fn () => throw new RuntimeException('Broadcast unavailable'));

    $image = app(ImageUploadAction::class)->stageImageFile(UploadedFile::fake()->image('saved.jpg'), 'Saved');

    Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Queue unavailable');
    Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Broadcast unavailable');
    expect($image->fresh()->status)->toBe(ImageStatus::FAILED);
    Storage::disk('photographs')->assertExists($image->getFirstMedia('images')->getPathRelativeToRoot());
});

it('does not mark an already processing upload as failed on a late queue error', function () {
    Exceptions::fake();
    Storage::fake('photographs');
    config(['media-library.queue_connection_name' => 'database']);
    Event::fake([ImageStatusUpdated::class]);
    Event::listen(JobQueueing::class, function () {
        Image::where('slug', 'saved')->update(['status' => ImageStatus::PROCESSING]);
        throw new RuntimeException('Queue acknowledgement lost');
    });

    $image = app(ImageUploadAction::class)->stageImageFile(UploadedFile::fake()->image('saved.jpg'), 'Saved');

    Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Queue acknowledgement lost');
    Event::assertNotDispatched(ImageStatusUpdated::class);
    expect($image->status)->toBe(ImageStatus::PROCESSING)->and($image->fresh()->status)->toBe(ImageStatus::PROCESSING);
});
