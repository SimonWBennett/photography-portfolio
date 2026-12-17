<?php

use App\Models\Page;
use Illuminate\Routing\CompiledRouteCollection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('resolves new pages and reserves application routes from the compiled route cache', function () {
    $path = 'bootstrap/cache/pages-'.bin2hex(random_bytes(12)).'.php';

    try {
        Process::path(base_path())
            ->env(['APP_ENV' => 'testing', 'APP_ROUTES_CACHE' => $path])
            ->run([PHP_BINARY, 'artisan', 'route:cache', '--no-interaction'])
            ->throw();

        require base_path($path);
        expect(Route::getRoutes())->toBeInstanceOf(CompiledRouteCollection::class);

        $this->actingAsAdmin();
        $input = ['title' => 'Licensing', 'body' => '**Terms**', 'published_at' => now()->subMinute()->toISOString()];
        foreach (['blog', 'photo-book', 'login'] as $slug) {
            $this->postJson(route('admin.pages.store'), $input + ['slug' => $slug])->assertInvalid('slug');
        }
        $this->get('/blog')->assertInertia(fn (Assert $view) => $view->component('blog/index'));

        $this->postJson(route('admin.pages.store'), $input)->assertCreated();
        $page = Page::sole();
        expect($page->publicUrl())->toBe('/licensing');
        $this->get('/licensing')->assertInertia(fn (Assert $view) => $view->component('pages/show')->where('title', 'Licensing'));
        $this->get('/licensing/more')->assertNotFound();
        $this->putJson(route('admin.pages.update', $page), $input + ['slug' => 'terms'])->assertOk();
        $this->get('/licensing')->assertNotFound();
        $this->get('/terms')->assertOk();
        $this->deleteJson(route('admin.pages.destroy', 'terms'))->assertNoContent();
        $this->get('/terms')->assertNotFound();
    } finally {
        File::delete(base_path($path));
    }
});

it('serves a single published segment exactly at publication with safe HTML', function () {
    $this->travelTo('2030-01-01 12:00:00');
    $page = Page::factory()->create(['slug' => 'contact', 'body' => "**Contact** [safe](https://example.com) [bad](javascript:alert(1))\n\n<script>alert(2)</script>"]);
    expect($page->publicUrl())->toBe('/contact');
    $this->get('/contact')->assertNotFound();
    $page->update(['published_at' => now()->addSecond()]);
    $this->get('/contact')->assertNotFound();
    $this->travel(1)->second();
    $this->get('/contact?source=menu')->assertOk()->assertInertia(fn (Assert $view) => $view->component('pages/show')
        ->where('title', $page->title)->missing('body')->missing('summary')
        ->where('bodyHtml', function (string $html): bool {
            expect($html)->toContain('<strong>Contact</strong>', 'href="https://example.com"')->not->toContain('javascript:', '<script', 'alert(2)');

            return true;
        }));
    $this->post('/contact')->assertMethodNotAllowed();
    $page->update(['slug' => 'enquiries']);
    $this->get('/contact')->assertNotFound();
    $this->get('/enquiries')->assertOk();
    $page->delete();
    $this->get('/enquiries')->assertNotFound();
});

it('keeps existing routes ahead of pages and rejects invalid or unknown paths', function () {
    foreach (['blog', 'login', 'admin', 'up', 'photo-book', 'nested'] as $slug) {
        Page::factory()->create(['slug' => $slug, 'published_at' => now()]);
    }
    $this->get('/')->assertInertia(fn (Assert $view) => $view->component('home'));
    $this->get('/blog')->assertInertia(fn (Assert $view) => $view->component('blog/index'));
    $this->get('/login')->assertInertia(fn (Assert $view) => $view->component('auth/login'));
    $this->get('/admin')->assertRedirectToRoute('login');
    $this->get('/up')->assertOk()->assertDontSee('pages/show');
    foreach (['/unknown', '/photo-book', '/nested/path', '/nested%2Fpath', '/invalid_slug', '/'.str_repeat('b', 256)] as $path) {
        $this->get($path)->assertNotFound();
    }
});
