<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('creates a draft without a summary and protects system fields', function () {
    $this->actingAsAdmin()->getJson(route('admin.pages.create'))->assertOk()->assertJsonPath('data.body', '');
    $input = ['title' => 'Copyright & Credits', 'body' => "    code\n\n**Rights**\n"];
    $this->postJson(route('admin.pages.store'), $input + ['id' => 400, 'deleted_at' => now(), 'summary' => 'ignored'])
        ->assertCreated()->assertJson(['data' => $input + ['slug' => 'copyright-and-credits', 'published_at' => null]])
        ->assertJsonStructure(['data' => ['id', 'created_at', 'updated_at']])->assertJsonMissingPath('data.summary');

    expect(Page::sole()->id)->not->toBe(400);
    $this->get(route('admin.pages.index'))->assertInertia(fn (Assert $view) => $view->component('admin/pages/index')
        ->has('pages.data', 1)->missing('pages.data.0.body')->where('pages.data.0.is_scheduled', false));
});

it('updates by original slug, preserves omitted fields and soft deletes', function () {
    $this->travelTo('2030-01-01 12:00:00');
    $page = Page::factory()->create(['slug' => 'terms']);
    $this->actingAsAdmin()->getJson(route('admin.pages.edit', $page))->assertOk()->assertJsonPath('data.body', $page->body);
    $input = ['title' => 'Licence', 'body' => 'Text'];
    $this->putJson(route('admin.pages.update', $page), $input + ['published_at' => '2031-01-01T12:00:00+01:00'])
        ->assertOk()->assertJsonPath('data.slug', 'terms')->assertJsonPath('data.published_at', '2031-01-01T11:00:00.000000Z');
    $this->get(route('admin.pages.index'))->assertInertia(fn (Assert $view) => $view->where('pages.data.0.is_scheduled', true));
    $this->putJson(route('admin.pages.update', $page), $input + ['slug' => 'licensing'])
        ->assertOk()->assertJsonPath('data.published_at', '2031-01-01T11:00:00.000000Z');
    $this->getJson(route('admin.pages.show', 'terms'))->assertNotFound();
    $this->putJson(route('admin.pages.update', 'licensing'), $input + ['published_at' => null])
        ->assertOk()->assertJsonPath('data.published_at', null);
    $this->deleteJson(route('admin.pages.destroy', 'licensing'))->assertNoContent();
    $this->assertSoftDeleted($page);
    $this->getJson(route('admin.pages.edit', 'licensing'))->assertNotFound();
    $this->postJson(route('admin.pages.store'), $input + ['slug' => 'licensing'])->assertInvalid('slug');
});

it('blocks invalid, duplicate and reserved paths on creation and edit', function () {
    Route::post('incoming/items', fn () => 'test');
    Route::get('{issue}', fn () => 'test')->where('issue', 'issue-[0-9]+');
    $page = Page::factory()->create(['slug' => 'copyright']);
    Page::factory()->create(['slug' => 'taken']);
    $this->actingAsAdmin();
    foreach (['taken', 'admin', 'register', 'create', 'photo-book', 'up', 'login', 'blog', 'storage', 'incoming', 'issue-123', 'Two', 'a/b', 'x--y', str_repeat('a', 256)] as $slug) {
        $input = ['title' => 'Title', 'body' => 'Body', 'slug' => $slug];
        $this->postJson(route('admin.pages.store'), $input)->assertInvalid('slug');
        $this->putJson(route('admin.pages.update', $page), $input)->assertInvalid('slug');
    }
    $this->postJson(route('admin.pages.store'), ['title' => 'Blog', 'body' => 'Text'])->assertInvalid('slug');
    $this->assertDatabaseHas('pages', $page->getAttributes());
});

it('rejects unsafe Markdown and invalid dates without writing', function () {
    $page = Page::factory()->create();
    $input = ['title' => '<i>Unsafe</i>', 'body' => '[link](java%73cript%3Aalert)', 'published_at' => '2030-02-31 10:00:00'];
    $this->actingAsAdmin()->postJson(route('admin.pages.store'), [])->assertInvalid(['title', 'body', 'slug']);
    $this->postJson(route('admin.pages.store'), $input)->assertInvalid(['title', 'body', 'published_at']);
    $this->putJson(route('admin.pages.update', $page), ['body' => '&lt;script&gt;'] + $input)->assertInvalid(['title', 'body', 'published_at']);
    $this->assertDatabaseHas('pages', $page->getAttributes());
});

it('requires an active verified session and keeps page and image grants independent', function () {
    $page = Page::factory()->create();
    foreach (app('router')->getRoutes() as $route) {
        if ($route->named('admin.pages.*')) {
            $this->json($route->methods()[0], route($route->getName(), $route->parameterNames() ? [$page] : []))->assertUnauthorized();
        }
    }
    $this->actingAs(User::factory()->administrator()->unverified()->create())->getJson('/admin/pages')->assertForbidden();
    $this->actingAs(User::factory()->administrator()->create())->getJson('/admin/pages')->assertForbidden();
    $this->actingAs(User::factory()->administrator()->withTwoFactor()->create(['suspended' => true]))->getJson('/admin/pages')->assertUnauthorized();
    $user = User::factory()->withTwoFactor()->create(['permissions' => '0400']);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id]);
    $this->get(route('admin.pages.show', $page))->assertInertia(fn (Assert $view) => $view->component('admin/pages/show')->where('page.body', $page->body));
    $this->getJson(route('admin.pages.show', $page))->assertOk()
        ->assertJsonPath('data.body', $page->body)->assertJsonPath('data.published_at', null);
    $this->deleteJson(route('admin.pages.destroy', $page))->assertForbidden();
    $user->forceFill(['permissions' => '0C00'])->save();
    $this->get(route('admin.pages.create'))->assertInertia(fn (Assert $view) => $view->reloadOnly('images', fn (Assert $partial) => $partial->where('images', null)));
    $user->forceFill(['permissions' => '0C'])->save();
    $this->getJson(route('admin.pages.show', $page))->assertForbidden();
});
