<?php

use App\Models\Page;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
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
