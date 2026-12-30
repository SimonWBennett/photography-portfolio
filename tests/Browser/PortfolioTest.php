<?php

use App\Models\Image;
use App\Models\PhotoBook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('keeps selected photos while paging through the library', function () {
    $this->actingAsAdmin();
    foreach (range(1, 7) as $i) {
        Image::create(['title' => "Photo $i", 'filename' => "$i.jpg"]);
    }
    visit('/admin/photos')->assertSee('Page 1 of 2')
        ->click('[aria-label="Select all photos on this page"]')
        ->click('Last')->assertSee('Photo 7')->click('Previous')->assertSee('Photo 1')
        ->click('Next')->assertSee('Photo 7')->click('First')->assertSee('Photo 1')
        ->click('Next')->assertSee('Photo 7')->assertSee('Delete 6 Photos')
        ->click('[aria-label="Select photo: Photo 7"]')->click('Delete 7 Photos')->click('Confirm deletion')->assertSee('No photos yet');
});

it('preserves a cover and included images across searches and shows the persisted URL', function () {
    $this->actingAsAdmin();
    foreach (range(1, 7) as $i) {
        Image::create(['title' => "View $i", 'filename' => "$i.jpg"]);
    }
    visit('/admin/photo-books/create')->type('#title', 'Views & Places @ Night')
        ->assertSee('/photo-book/views-and-places-at-night')
        ->type('#description', 'Our book')
        ->click('[aria-label="Include View 1"]')->click('Next')->assertSee('View 7')
        ->click('[aria-label="Include View 7"]')->click('[aria-label="Use View 7 as the cover"]')
        ->type('[aria-label="Search images"]', 'View 1')->click('button:text-is("Search")')
        ->assertChecked('[aria-label="Include View 1"]')->assertSee('Cover preview unavailable')
        ->click('Save')->assertSee('Views & Places @ Night');
    $book = PhotoBook::sole();
    expect($book->images()->count())->toBe(2)->and($book->coverImage->slug)->toBe('view-7');
    visit('/admin/photo-books/'.$book->slug.'/edit')->assertSee('Cover preview unavailable')->type('#title', 'Changed')->assertSee('/photo-book/views-and-places-at-night');
});

it('keeps focus on the gallery opener and browses large conversions', function () {
    config(['media-library.queue_connection_name' => 'sync']);
    Storage::fake('photographs');
    $book = PhotoBook::create(['title' => 'Coast', 'description' => 'Cliffs', 'slug' => 'coast', 'published' => true]);
    foreach (['Sunrise', 'Sunset'] as $title) {
        $image = Image::create(['title' => $title, 'filename' => $title.'.jpg']);
        $media = $image->addMedia(UploadedFile::fake()->image($image->filename))->toMediaCollection('images', 'photographs');
        expect($media->fresh()->hasGeneratedConversion('large'))->toBeTrue();
        $book->images()->attach($image);
    }
    $book->update(['cover_image_id' => $image->id]);
    $opener = '[aria-label="View photo: Sunrise"]';
    visit('/photo-book/coast')->assertAttribute('[aria-label="View photo: Sunset"] img', 'fetchpriority', 'high')
        ->assertAttributeContains($opener.' img', 'src', '/small')
        ->click($opener)->assertAttributeContains('[role="dialog"] img', 'src', '/large')
        ->keys('[aria-label="Next photo"]', 'ArrowRight')->assertAttribute('[role="dialog"] img', 'alt', 'Sunset')
        ->keys('[aria-label="Previous photo"]', 'ArrowLeft')->assertAttribute('[role="dialog"] img', 'alt', 'Sunrise')
        ->keys('[aria-label="Previous photo"]', 'Escape')->assertFocused($opener);
});

it('keeps the cover and lightbox available when paging through a public gallery', function () {
    config(['collection-limits.public_page_size' => 1]);
    Storage::fake('photographs');
    Queue::fake();
    $book = PhotoBook::create(['title' => 'Views', 'description' => 'Cliffs', 'slug' => 'views', 'published' => true]);
    foreach (['Sunrise', 'Midday', 'Sunset'] as $title) {
        $image = Image::create(['title' => $title, 'filename' => $title.'.jpg', 'caption' => $title.' caption']);
        $image->addMedia(UploadedFile::fake()->image($image->filename))->toMediaCollection('images', 'photographs');
        $book->images()->attach($image);
    }
    $book->update(['cover_image_id' => $image->id]);

    visit('/photo-book/views')->assertVisible('[aria-label="View photo: Sunrise"]')
        ->assertVisible('[aria-label="View photo: Sunset"]')->click('Next')
        ->assertSee('Page 2 of 2')->assertNotPresent('[aria-label="View photo: Sunrise"]')
        ->assertVisible('[aria-label="View photo: Sunset"]')->click('[aria-label="View photo: Midday"]')
        ->assertAttribute('[role="dialog"] img', 'alt', 'Midday')
        ->keys('[aria-label="Next photo"]', 'ArrowRight')->assertAttribute('[role="dialog"] img', 'alt', 'Sunset')
        ->keys('[aria-label="Previous photo"]', 'Escape')->assertFocused('[aria-label="View photo: Midday"]')
        ->assertNoJavaScriptErrors();
});

it('allows keeping or discarding unsaved photo edits', function () {
    $this->actingAsAdmin();
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $page = visit('/admin/photos/lake/edit');

    $page->type('#title', 'Pond')
        ->click('Cancel')
        ->assertSee('Discard unsaved changes?')
        ->click('Keep editing')
        ->assertNotPresent('[role="dialog"]')
        ->assertPathIs('/admin/photos/lake/edit')
        ->assertValue('#title', 'Pond');

    $page->click('Cancel')
        ->assertSee('Discard unsaved changes?')
        ->click('Discard changes')
        ->assertPathIs('/admin/photos')
        ->assertSee('Lake');

    expect($image->refresh()->title)->toBe('Lake');
});

it('asks again before leaving unsaved edits after a failed history traversal', function () {
    $this->actingAsAdmin();
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);

    visit('/admin/photos/lake/edit')->type('#title', 'Pond')
        ->assertScript('function() {
            navigation.traverseTo = () => ({
                committed: Promise.resolve(navigation.currentEntry),
                finished: Promise.reject(new Error("Traversal interrupted"))
            });
            window.tryPrevious = () => navigation.dispatchEvent(Object.assign(
                new Event("navigate", {cancelable: true}),
                {navigationType: "traverse", destination: {sameDocument: true, key: "previous"}}
            ));
            return window.tryPrevious();
        }', false)
        ->click('Discard changes')->assertNotPresent('[role="dialog"]')
        ->assertScript('window.tryPrevious()', false)
        ->assertSee('Discard unsaved changes?')->click('Keep editing')
        ->assertValue('#title', 'Pond')->assertNoJavaScriptErrors();

    expect($image->fresh()->title)->toBe('Lake');
});
