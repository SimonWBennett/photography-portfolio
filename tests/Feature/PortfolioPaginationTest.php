<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Image;
use App\Models\MenuItem;
use App\Models\PhotoBook;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    foreach (range(1, 8) as $id) {
        Image::create(['title' => "View $id", 'filename' => "$id.jpg"]);
    }
});

it('bounds the photo page and returns only its rows', function (string $page, int $current, int $size) {
    $this->get(route('admin.photos.index', ['page' => $page]))
        ->assertInertia(fn (Assert $p) => $p->where('images.meta.current_page', $current)
            ->where('images.meta.per_page', 6)->where('images.meta.last_page', 2)
            ->where('images.meta.total', 8)->has('images.data', $size)
            ->where('images.data.0.slug', $current === 1 ? 'view-1' : 'view-7'));
})->with([['0', 1, 6], ['invalid', 1, 6], ['-1', 1, 6], ['2', 2, 2], ['999', 2, 2], ['last', 2, 2]]);

it('clamps the page after bulk deletion across pages', function () {
    $this->delete(route('admin.photos.deleteSelected'), ['page' => 2, 'slugs' => ['view-1', 'view-7', 'view-8']])->assertRedirect(route('admin.photos.index', ['page' => 2]));
    $this->get('/admin/photos?page=2')->assertInertia(fn (Assert $p) => $p->where('images.meta.current_page', 1)->has('images.data', 5)->where('images.data.0.slug', 'view-2'));
});

it('searches only active images and includes off-page cover data separately', function () {
    $cover = Image::whereSlug('view-8')->firstOrFail();
    $book = PhotoBook::create(['title' => 'Views', 'slug' => 'views', 'description' => 'Scenes', 'cover_image_id' => $cover->id]);
    $book->images()->attach($cover);
    $this->get('/admin/photo-books/views/edit?search=View%201')
        ->assertInertia(fn (Assert $p) => $p->has('images.data', 1)->where('images.data.0.slug', 'view-1')
            ->missing('images.data.0.status')->missing('images.data.0.caption')
            ->where('photoBook.image_slugs', ['view-8'])->where('photoBook.cover.slug', 'view-8')
            ->where('photoBook.cover.url', null));
    $cover->delete();
    $this->get('/admin/photo-books/create?search=8')->assertInertia(fn (Assert $p) => $p->has('images.data', 0));
});

it('queries active public navigation only for full public visits', function () {
    MenuItem::factory()->create(['text' => 'Later', 'position' => 2]);
    MenuItem::factory()->inactive()->create(['position' => 1]);
    $first = MenuItem::factory()->create(['text' => 'Earlier', 'position' => 1]);
    DB::enableQueryLog();
    $menuQueryCount = fn (): int => count(array_filter(
        DB::getQueryLog(),
        static fn (array $entry): bool => str_contains($entry['query'], 'menu_items'),
    ));
    $this->get('/admin/photos')->assertOk();
    expect($menuQueryCount())->toBe(0);
    $this->get('/photo-books', ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'photobooks/index', 'X-Inertia-Partial-Data' => 'photoBooks', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request())])->assertOk()->assertJsonMissingPath('props.site');
    expect($menuQueryCount())->toBe(0);
    $this->get('/photo-books')->assertInertia(fn (Assert $p) => $p->has('site.mainNavigation', 2)->where("site.mainNavigation.{$first->id}.text", 'Earlier'));
    expect($menuQueryCount())->toBe(1);
});

it('refreshes only the displayed conversion statuses', function () {
    Image::whereSlug('view-8')->update(['status' => 'processing']);
    $this->get('/admin/photos?page=2')->assertInertia(fn (Assert $p) => $p->reloadOnly('images', fn (Assert $partial) => $partial->has('images.data', 2)->where('images.data.1.status', 'processing')->missing('site')));
});

it('hydrates only one page of models for the library and selector', function (string $url) {
    foreach (range(9, 60) as $id) {
        Image::create(['title' => "View $id", 'filename' => "$id.jpg"]);
    }

    $retrieved = [];
    Image::retrieved(function (Image $image) use (&$retrieved) {
        $retrieved[] = $image->slug;
    });

    $this->get($url.'?page=5')->assertInertia(fn (Assert $page) => $page
        ->where('images.meta.total', 60)->has('images.data', 6));
    expect($retrieved)->toBe(['view-25', 'view-26', 'view-27', 'view-28', 'view-29', 'view-30']);
})->with(['/admin/photos', '/admin/photo-books/create']);
