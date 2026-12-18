<?php

use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAsAdmin();
});

it('shares an empty admin menu when the cache is empty', function () {
    $this->get(route('admin.home'))
        ->assertInertia(fn (Assert $page) => $page->where('adminMenu', []));
});

it('shares the array menu produced by the admin menu command', function () {
    $this->artisan('app:build-admin-menu')->assertSuccessful();
    $menu = Cache::get(config('site-settings.adminMenuCacheKey'));

    expect($menu)->toBeArray();
    $photos = array_column($menu, null, 'key')['photos'];
    expect($photos['children'])->toBeArray()
        ->and(array_column($photos['children'], 'key'))->toContain('photos.upload');

    $this->get(route('admin.home'))
        ->assertInertia(fn (Assert $page) => $page->where('adminMenu', $menu));
});

it('links to Blog Posts and Pages between Photo Books and Navigation', function () {
    $this->artisan('app:build-admin-menu')->assertSuccessful();
    $menu = Cache::get(config('site-settings.adminMenuCacheKey'));
    $position = array_search('blog-posts', array_column($menu, 'key'), true);

    expect(array_column(array_slice($menu, $position - 1, 4), 'text'))
        ->toBe(['Photo Books', 'Blog Posts', 'Pages', 'Navigation'])
        ->and($menu[$position + 1]['children'][0]['href'])->toBe(route('admin.pages.create', absolute: false))
        ->and($menu[$position]['href'])->toBe(route('admin.blog-posts.index', absolute: false));
});

it('shares legacy cached collections as ordered lists with empty children for leaves', function () {
    $photos = ['key' => 'photos', 'text' => 'Photos', 'parent' => 'top-level', 'order' => 20, 'href' => '/admin/photos'];
    $upload = ['key' => 'photos.upload', 'text' => 'Upload', 'parent' => 'photos', 'order' => 10, 'href' => '/admin/photos/upload'];
    $navigation = ['key' => 'navigation', 'text' => 'Navigation', 'parent' => 'top-level', 'order' => 30, 'href' => '/admin/navigation'];
    Cache::forever(config('site-settings.adminMenuCacheKey'), collect([
        'photos' => [...$photos, 'children' => collect([4 => $upload])],
        'navigation' => $navigation,
    ]));

    $this->get(route('admin.home'))
        ->assertInertia(fn (Assert $page) => $page->where('adminMenu', [
            [...$photos, 'children' => [$upload]],
            [...$navigation, 'children' => []],
        ]));
});

it('hides legacy menu entries with unknown routes or mismatched destinations', function () {
    Cache::forever(config('site-settings.adminMenuCacheKey'), [
        ['key' => 'missing', 'href' => '/admin/photos'],
        ['key' => 'photos', 'href' => '/admin/users'],
    ]);

    $this->get(route('admin.home'))->assertInertia(fn (Assert $page) => $page->where('adminMenu', []));
});
