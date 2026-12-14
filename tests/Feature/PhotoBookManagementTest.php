<?php

use App\Models\Image;
use App\Models\PhotoBook;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('creates, lists, edits and updates a photo book through the admin routes', function () {
    $cover = Image::create(['filename' => 'coast.jpg', 'title' => 'Coast', 'alt_text' => 'Cliffs by the sea']);
    $other = Image::create(['filename' => 'hills.jpg', 'title' => 'Hills']);

    $this->get(route('admin.photo-books.create'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/photobooks/create')->has('images.data', 2));

    $this->postJson(route('admin.photo-books.store'), [
        'title' => 'Coast & Hills',
        'slug' => 'ignored-slug',
        'description' => 'A landscape collection',
        'image_slugs' => [$cover->slug, $other->slug],
        'cover_image_slug' => $cover->slug,
    ])->assertRedirectToRoute('admin.photo-books.index');

    $book = PhotoBook::query()->sole();
    expect($book->slug)->toBe('coast-and-hills')
        ->and($book->cover_image_id)->toBe($cover->id)
        ->and($book->coverImage->is($cover))->toBeTrue()
        ->and($book->images()->count())->toBe(2)
        ->and($cover->photoBooks()->sole()->is($book))->toBeTrue()
        ->and($cover->coveredPhotoBooks()->sole()->is($book))->toBeTrue();

    $editUrl = route('admin.photo-books.edit', ['photoBook' => $book->slug], false);
    $updateUrl = route('admin.photo-books.update', ['photoBook' => $book->slug], false);
    $this->get(route('admin.photo-books.index'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/photobooks/index')
            ->has('photoBooks', 1)
            ->where('photoBooks.0.images_count', 2)
            ->where('photoBooks.0.cover_alt', 'Cliffs by the sea')
            ->where('photoBooks.0.edit_url', $editUrl));

    $this->get($editUrl.'?slug=unrelated')
        ->assertInertia(fn (Assert $page) => $page->component('admin/photobooks/edit')
            ->where('slug', $book->slug)
            ->where('saveUrl', $updateUrl)
            ->where('photoBook.title', 'Coast & Hills')
            ->where('photoBook.cover_image_slug', $cover->slug)
            ->has('photoBook.image_slugs', 2)
            ->has('images.data', 2));

    $this->putJson($updateUrl, [
        'title' => 'Only Hills',
        'description' => 'Updated collection',
        'slug' => 'attempted-rename',
        'image_slugs' => [$other->slug],
        'cover_image_slug' => $other->slug,
    ])->assertRedirectToRoute('admin.photo-books.index');

    $book->refresh();
    expect($book->slug)->toBe('coast-and-hills')
        ->and($book->title)->toBe('Only Hills')
        ->and($book->description)->toBe('Updated collection')
        ->and($book->cover_image_id)->toBe($other->id)
        ->and($book->images()->sole()->is($other))->toBeTrue();

    $this->putJson($updateUrl, [
        'title' => 'Empty', 'description' => 'No images yet', 'image_slugs' => [],
    ])->assertRedirectToRoute('admin.photo-books.index');

    expect($book->refresh()->cover_image_id)->toBeNull()
        ->and($book->images()->count())->toBe(0);
});

it('rejects malformed data on both write routes without changing the book', function (array $overrides, string $error) {
    $book = PhotoBook::create(['title' => 'Original', 'slug' => 'original', 'description' => 'Original description']);
    $payload = array_replace(['title' => 'New book', 'description' => 'Description', 'image_slugs' => []], $overrides);

    $this->postJson(route('admin.photo-books.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors($error);
    $this->putJson(route('admin.photo-books.update', $book->slug), $payload)->assertUnprocessable()->assertJsonValidationErrors($error);

    expect(PhotoBook::query()->count())->toBe(1)
        ->and($book->refresh()->title)->toBe('Original')
        ->and($book->images()->count())->toBe(0);
})->with([
    'empty title' => [['title' => ''], 'title'],
    'array title' => [['title' => ['unexpected']], 'title'],
    'long title' => [['title' => str_repeat('a', 256)], 'title'],
    'empty description' => [['description' => ''], 'description'],
    'missing list' => [['image_slugs' => null], 'image_slugs'],
    'scalar list' => [['image_slugs' => '1'], 'image_slugs'],
    'keyed list' => [['image_slugs' => ['first' => 1]], 'image_slugs'],
    'nested list' => [['image_slugs' => [[1]]], 'image_slugs.0'],
    'boolean ID' => [['image_slugs' => [true]], 'image_slugs.0'],
    'fractional ID' => [['image_slugs' => [1.5]], 'image_slugs.0'],
    'numeric ID' => [['image_slugs' => [999]], 'image_slugs.0'],
    'unknown slug' => [['image_slugs' => ['unknown-photo']], 'image_slugs.0'],
    'invalid cover' => [['cover_image_slug' => ['unexpected']], 'cover_image_slug'],
    'boolean cover' => [['cover_image_slug' => true], 'cover_image_slug'],
    'unselected cover' => [['cover_image_slug' => 'unknown-photo'], 'cover_image_slug'],
]);

it('rejects repeated and deleted image selections', function () {
    $image = Image::create(['filename' => 'cover.jpg', 'title' => 'Cover']);
    $payload = ['title' => 'Album', 'description' => 'Description'];

    $this->postJson(route('admin.photo-books.store'), $payload + ['image_slugs' => [$image->slug, $image->slug]])
        ->assertUnprocessable()->assertJsonValidationErrors('image_slugs.0');

    $image->delete();
    $this->postJson(route('admin.photo-books.store'), $payload + ['image_slugs' => [$image->slug], 'cover_image_slug' => $image->slug])
        ->assertUnprocessable()->assertJsonValidationErrors('image_slugs.0');

    $this->assertDatabaseCount('photo_books', 0);
});

it('rejects unusable and reserved generated slugs', function () {
    $payload = ['description' => 'Description', 'image_slugs' => []];

    $this->postJson(route('admin.photo-books.store'), $payload + ['title' => '!!!'])
        ->assertUnprocessable()->assertJsonValidationErrors('slug');

    $this->postJson(route('admin.photo-books.store'), $payload + ['title' => 'Coast & Hills'])
        ->assertRedirectToRoute('admin.photo-books.index');

    $book = PhotoBook::query()->sole();
    $book->delete();

    $this->postJson(route('admin.photo-books.store'), $payload + ['title' => 'Coast and Hills'])
        ->assertUnprocessable()->assertJsonValidationErrors('slug');
    $this->getJson(route('admin.photo-books.edit', $book->slug))->assertNotFound();
    $this->putJson(route('admin.photo-books.update', $book->slug), $payload + ['title' => 'Changed'])
        ->assertNotFound();
    $this->get(route('admin.photo-books.index'))
        ->assertInertia(fn (Assert $page) => $page->has('photoBooks', 0));
    $this->assertSoftDeleted($book);
});

it('returns 404 for missing photo books before rendering or validating updates', function () {
    $this->getJson(route('admin.photo-books.edit', 'missing'))->assertNotFound();
    $this->putJson(route('admin.photo-books.update', 'missing'))->assertNotFound();
});

it('requires authentication to read or write photo books', function () {
    auth()->forgetGuards();

    $this->getJson(route('admin.photo-books.index'))->assertUnauthorized();
    $this->getJson(route('admin.photo-books.create'))->assertUnauthorized();
    $this->getJson(route('admin.photo-books.edit', 'missing'))->assertUnauthorized();
    $this->postJson(route('admin.photo-books.store'))->assertUnauthorized();
    $this->putJson(route('admin.photo-books.update', 'missing'))->assertUnauthorized();
});
