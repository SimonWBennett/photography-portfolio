<?php

use App\Models\Image;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PhotoBook;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('paginates published books in stable title and slug order and ignores requested sizes', function (string $query, int $current, array $slugs) {
    config(['collection-limits.public_page_size' => 2]);
    foreach (['echo', 'delta', 'alpha', 'bravo', 'charlie', 'draft', 'deleted'] as $slug) {
        $book = PhotoBook::create(['title' => 'Same title', 'slug' => $slug, 'description' => 'Description', 'published' => $slug !== 'draft']);
        if ($slug === 'deleted') {
            $book->delete();
        }
    }
    $retrieved = [];
    PhotoBook::retrieved(function (PhotoBook $book) use (&$retrieved) {
        $retrieved[] = $book->slug;
    });

    $this->get('/photo-books?per_page=5000&'.$query)->assertInertia(fn (Assert $page) => $page
        ->where('pagination.current_page', $current)->where('pagination.per_page', 2)
        ->where('pagination.total', 5)->has('photoBooks', count($slugs)));
    expect($retrieved)->toBe($slugs);
    $this->get('/photo-book/draft')->assertNotFound();
})->with([
    ['page=bad', 1, ['alpha', 'bravo']],
    ['page=-1', 1, ['alpha', 'bravo']],
    ['page[]=2', 1, ['alpha', 'bravo']],
    ['page=2', 2, ['charlie', 'delta']],
    ['page=999', 3, ['echo']],
    ['page=last', 3, ['echo']],
]);

it('paginates admin accounts for both views and bounds JSON responses', function (string $url, string $prop) {
    $this->getJson($url)->assertUnauthorized();
    $this->actingAsAdmin();
    config(['collection-limits.admin_page_size' => 2]);
    User::query()->update(['name' => 'Same name']);
    $users = User::factory()->count(3)->create(['name' => 'Same name']);
    $last = $users->last()->id;
    $this->get($url.'?page=2')->assertInertia(fn (Assert $page) => $page
        ->where('pagination.current_page', 2)->has($prop, 2)->where($prop.'.1.id', $last));
    $this->getJson($url.'?page=999&per_page=1000')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 2)->assertJsonPath('data.1.id', $last);
    $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
})->with([['/admin/users', 'users'], ['/admin/permissions', 'accounts']]);

it('hydrates only the requested pages without their bodies', function () {
    $this->actingAsAdmin();
    config(['collection-limits.admin_page_size' => 2]);
    $pages = Page::factory()->count(3)->create();
    $pages->first()->update(['published_at' => now()]);
    $hydrated = [];
    Page::retrieved(function (Page $page) use (&$hydrated) {
        $hydrated[] = $page->getAttributes();
    });

    $this->get('/admin/pages?page=invalid')->assertInertia(fn (Assert $page) => $page
        ->where('pages.meta.current_page', 1)->where('pages.meta.total', 3)
        ->has('pages.data', 2)->where('pages.data.0.id', $pages[2]->id)->missing('pages.data.0.body'));
    expect(array_column($hydrated, 'id'))->toBe([$pages[2]->id, $pages[1]->id]);
    expect($hydrated[0])->not->toHaveKey('body');
    $this->get('/admin/pages?page=99')->assertInertia(fn (Assert $page) => $page
        ->has('pages.data', 1)->where('pages.data.0.id', $pages[0]->id));
});

it('bounds navigation search while keeping linked page metadata and excluding deleted pages', function () {
    $this->actingAsAdmin();
    config(['collection-limits.navigation_options' => 1]);
    $first = Page::factory()->create(['title' => 'Find me', 'slug' => 'first']);
    Page::factory()->create(['title' => 'Find me', 'slug' => 'second']);
    $linked = Page::factory()->create(['title' => 'Outside search']);
    Page::factory()->create(['title' => 'Find a deleted page'])->delete();
    $item = MenuItem::factory()->create(['page_id' => $linked->id, 'href' => null]);
    $target = "menus.header.main.0_{$item->position}_{$item->id}.page";

    $this->get(route('admin.navigation', ['page_search' => 'Find', 'limit' => 999]))
        ->assertInertia(fn (Assert $page) => $page->has('pageOptions', 1)
            ->where('pageOptions.0.id', $first->id)->missing('pageOptions.0.body')
            ->where($target.'.id', $linked->id)->missing($target.'.body'));
    $this->get(route('admin.navigation', ['page_search' => ['Find']]))
        ->assertInertia(fn (Assert $page) => $page->has('pageOptions', 1)->where('pageOptions.0.id', $first->id));
    $this->get(route('admin.navigation', ['page_search' => 'missing']))
        ->assertInertia(fn (Assert $page) => $page->has('pageOptions', 0)->where($target.'.id', $linked->id));
});

it('rejects an oversized deletion before record validation and deletes exactly 100 atomically', function () {
    $this->actingAsAdmin();
    $slugs = array_map(fn (int $id) => Image::create(['title' => "Photo $id", 'filename' => "$id.jpg"])->slug, range(1, 100));
    $url = route('admin.photos.deleteSelected');
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->deleteJson($url, ['slugs' => [...$slugs, 'missing']])->assertUnprocessable()
        ->assertJsonValidationErrors('slugs')->assertJsonMissingValidationErrors('slugs.100');
    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql) => str_contains($sql, 'images')))->toBeEmpty();
    DB::disableQueryLog();

    $this->deleteJson($url, ['slugs' => [$slugs[0], 'missing']])->assertUnprocessable()->assertJsonValidationErrors('slugs.1');
    expect(Image::count())->toBe(100);
    $this->deleteJson($url, ['slugs' => $slugs])->assertRedirectToRoute('admin.photos.index');
    expect(Image::count())->toBe(0);
});

it('accepts 250 members and preserves oversized legacy memberships until explicitly reduced', function () {
    $this->actingAsAdmin();
    $images = collect(range(1, 251))->map(fn (int $id) => Image::create(['title' => "Photo $id", 'filename' => "$id.jpg"]));
    $slugs = $images->pluck('slug')->all();
    $payload = ['title' => 'Collection', 'description' => 'Description', 'image_slugs' => array_slice($slugs, 0, 250)];
    $this->postJson(route('admin.photo-books.store'), $payload)->assertRedirectToRoute('admin.photo-books.index');
    $book = PhotoBook::sole();
    expect($book->images()->count())->toBe(250);
    $book->images()->attach($images[250]);
    $book->update(['cover_image_id' => $images[250]->id]);
    $this->get('/admin/photo-books/collection/edit?page=2&search=Photo%201')
        ->assertInertia(fn (Assert $page) => $page->has('photoBook.image_slugs', 251)->where('photoBook.cover.slug', $slugs[250]));

    $oversized = ['image_slugs' => $slugs, 'title' => 'Changed'] + $payload;
    $this->postJson(route('admin.photo-books.store'), $oversized)->assertUnprocessable()->assertJsonValidationErrors('image_slugs');
    $this->putJson(route('admin.photo-books.update', $book->slug), $oversized)->assertUnprocessable()->assertJsonValidationErrors('image_slugs');
    expect(PhotoBook::count())->toBe(1)->and($book->refresh()->title)->toBe('Collection')
        ->and($book->cover_image_id)->toBe($images[250]->id)->and($book->images()->count())->toBe(251);
    $this->putJson(route('admin.photo-books.update', $book->slug), ['title' => 'Reduced'] + $payload)
        ->assertRedirectToRoute('admin.photo-books.index');
    expect($book->refresh()->title)->toBe('Reduced')->and($book->images()->count())->toBe(250)->and($book->cover_image_id)->toBeNull();
});

it('falls back to configured defaults when limits are invalid', function (mixed $value) {
    config(['collection-limits.public_page_size' => $value, 'collection-limits.bulk_image_deletion' => $value]);
    $this->get('/photo-books')->assertInertia(fn (Assert $page) => $page
        ->where('pagination.per_page', 24)->where('pagination.current_page', 1));
    $this->actingAsAdmin()->deleteJson(route('admin.photos.deleteSelected'), ['slugs' => array_fill(0, 101, 'unknown')])
        ->assertUnprocessable()->assertJsonValidationErrors('slugs')->assertJsonMissingValidationErrors('slugs.0');
})->with([0, -1, 'invalid', 1001]);
