<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('requires authentication on all navigation endpoints', function (string $method, string $name, array $parameters) {
    $this->call($method, route('admin.navigation'.$name, $parameters))
        ->assertRedirectToRoute('login');
})->with([
    'index' => ['GET', '', []],
    'create' => ['POST', '.create', []],
    'reorder' => ['PATCH', '.reorder', []],
    'edit' => ['PATCH', '.update', [1]],
    'status' => ['PATCH', '.updateStatus', [1]],
    'delete' => ['DELETE', '.destroy', [1]],
]);

describe('authenticated navigation management', function () {
    beforeEach(function () {
        $this->withoutVite();
        $this->actingAsAdmin();
    });

    it('marks a page as scheduled until its publication time in the navigation picker', function () {
        $this->travelTo('2030-01-01 12:00:00');
        $page = Page::factory()->create(['published_at' => now()->addSecond()]);

        $this->get(route('admin.navigation'))->assertInertia(fn (Assert $view) => $view
            ->where('pageOptions.0.id', $page->id)->where('pageOptions.0.status', 'Scheduled'));

        $this->travel(1)->second();
        $this->get(route('admin.navigation'))->assertInertia(fn (Assert $view) => $view
            ->where('pageOptions.0.status', 'Published'));
    });

    it('renders all available locations with no menus on an empty installation', function () {
        $this->get(route('admin.navigation'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/navigation/index')
                ->where('menuLocations', ['header', 'footer'])
                ->where('menus', []));
    });

    it('groups menu items by location and name and keeps inactive items and position ties', function () {
        $first = MenuItem::factory()->create(['position' => 3]);
        $second = MenuItem::factory()->inactive()->create(['position' => 3]);
        $child = MenuItem::factory()->create(['parent_id' => $first->id, 'position' => 4]);
        $secondary = MenuItem::factory()->create(['menu_name' => 'secondary']);
        $footer = MenuItem::factory()->footer()->create();

        $this->get(route('admin.navigation'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/navigation/index')
                ->where('menus.header.main', fn ($items) => $items->pluck('id')->values()->all() === [$first->id, $second->id, $child->id])
                ->where("menus.header.main.0_3_{$second->id}.is_active", false)
                ->where("menus.header.main.{$first->id}_4_{$child->id}.parent_id", $first->id)
                ->where('menus.header.secondary', fn ($items) => $items->pluck('id')->all() === [$secondary->id])
                ->where('menus.footer.main', fn ($items) => $items->pluck('id')->all() === [$footer->id]));
    });

    it('creates an active top-level item and normalizes its href', function (string $href, string $expected, int $position) {
        $this->postJson(route('admin.navigation.create'), [
            'menu_name' => 'main',
            'location' => 'footer',
            'text' => 'About',
            'href' => $href,
            'position' => $position,
        ])->assertRedirectToRoute('admin.navigation');

        $this->assertDatabaseHas('menu_items', [
            'menu_name' => 'main',
            'location' => 'footer',
            'text' => 'About',
            'href' => $expected,
            'position' => $position,
            'parent_id' => 0,
            'is_active' => true,
        ]);
    })->with([
        'missing slash and mixed case' => ['About Us', '/about-us', 0],
        'extra whitespace' => [" /STUDIO\t  PHOTOS ", '/studio-photos', 1],
        'root and maximum position' => ['/', '/', 65535],
    ]);

    it('creates a child under a top-level item in the same menu and location', function () {
        $parent = MenuItem::factory()->footer()->create(['menu_name' => 'secondary']);

        $this->postJson(route('admin.navigation.create'), [
            'menu_name' => 'secondary',
            'location' => 'footer',
            'text' => 'Studio',
            'href' => '/studio',
            'position' => 1,
            'parent_id' => $parent->id,
        ])->assertRedirectToRoute('admin.navigation');

        $this->assertDatabaseHas('menu_items', [
            'text' => 'Studio',
            'menu_name' => 'secondary',
            'location' => 'footer',
            'parent_id' => $parent->id,
            'position' => 1,
        ]);
    });

    it('requires all create fields except the parent ID', function () {
        $this->postJson(route('admin.navigation.create'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['menu_name', 'location', 'text', 'href', 'position']);

        $this->assertDatabaseEmpty('menu_items');
    });

    it('rejects malformed create fields without creating an item', function (string $field, mixed $value) {
        $this->postJson(route('admin.navigation.create'), array_replace([
            'menu_name' => 'main',
            'location' => 'header',
            'text' => 'Home',
            'href' => '/',
            'position' => 1,
        ], [$field => $value]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseEmpty('menu_items');
    })->with([
        'invalid location' => ['location', 'sidebar'],
        'oversized menu name' => ['menu_name', str_repeat('a', 256)],
        'oversized text' => ['text', str_repeat('a', 256)],
        'oversized normalized href' => ['href', str_repeat('a', 255)],
        'non-string href' => ['href', ['/home']],
        'blank href' => ['href', '  '],
        'negative position' => ['position', -1],
        'position outside column range' => ['position', 65536],
        'fractional position' => ['position', 1.5],
        'negative parent ID' => ['parent_id', -1],
    ]);

    it('rejects a missing parent, a child as a parent, and parents from another menu or location', function () {
        $parent = MenuItem::factory()->create();
        $child = MenuItem::factory()->create(['parent_id' => $parent->id]);
        $otherMenu = MenuItem::factory()->create(['menu_name' => 'secondary']);
        $otherLocation = MenuItem::factory()->footer()->create();

        foreach ([$child->id, $otherMenu->id, $otherLocation->id, $otherLocation->id + 1] as $parentId) {
            $this->postJson(route('admin.navigation.create'), [
                'menu_name' => 'main',
                'location' => 'header',
                'text' => 'Studio',
                'href' => '/studio',
                'position' => 1,
                'parent_id' => $parentId,
            ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        }

        $this->assertDatabaseCount('menu_items', 4);
    });

    it('updates only text and href and normalizes the edited href', function () {
        $parent = MenuItem::factory()->create();
        $item = MenuItem::factory()->inactive()->create(['parent_id' => $parent->id, 'position' => 7]);

        $this->patchJson(route('admin.navigation.update', $item), [
            'text' => 'New name',
            'href' => 'New Path',
            'position' => 2,
            'is_active' => true,
            'parent_id' => 0,
            'menu_name' => 'secondary',
            'location' => 'footer',
        ])->assertRedirectToRoute('admin.navigation');

        $this->assertDatabaseHas('menu_items', [
            'id' => $item->id,
            'text' => 'New name',
            'href' => '/new-path',
            'position' => 7,
            'is_active' => false,
            'parent_id' => $parent->id,
            'menu_name' => 'main',
            'location' => 'header',
        ]);
    });

    it('rejects invalid edits without partially changing the item', function (array $payload, string $field) {
        $item = MenuItem::factory()->create(['text' => 'Original', 'href' => '/original']);

        $this->patchJson(route('admin.navigation.update', $item), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseHas('menu_items', ['id' => $item->id, 'text' => 'Original', 'href' => '/original']);
    })->with([
        'missing text' => [['href' => '/new'], 'text'],
        'blank text' => [['text' => ' ', 'href' => '/new'], 'text'],
        'oversized text' => [['text' => str_repeat('a', 256), 'href' => '/new'], 'text'],
        'missing href' => [['text' => 'New'], 'href'],
        'blank href' => [['text' => 'New', 'href' => ' '], 'href'],
        'oversized normalized href' => [['text' => 'New', 'href' => str_repeat('a', 255)], 'href'],
        'non-string href' => [['text' => 'New', 'href' => ['/new']], 'href'],
    ]);

    it('can deactivate and reactivate an item without changing its text or position', function () {
        $item = MenuItem::factory()->create(['text' => 'Original', 'position' => 7]);

        foreach ([false, true] as $active) {
            $this->patchJson(route('admin.navigation.updateStatus', $item), [
                'is_active' => $active,
                'text' => 'Unchanged by status updates',
                'position' => 8,
            ])->assertRedirectToRoute('admin.navigation');

            $this->assertDatabaseHas('menu_items', [
                'id' => $item->id,
                'is_active' => $active,
                'text' => 'Original',
                'position' => 7,
            ]);
        }
    });

    it('requires a boolean for status updates', function (array $payload) {
        $item = MenuItem::factory()->create();

        $this->patchJson(route('admin.navigation.updateStatus', $item), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        expect($item->refresh()->is_active)->toBeTrue();
    })->with([
        'missing flag' => [[]],
        'invalid string' => [['is_active' => 'inactive']],
        'invalid number' => [['is_active' => 2]],
        'null flag' => [['is_active' => null]],
    ]);

    it('deletes only the selected child when the item has siblings', function () {
        $parent = MenuItem::factory()->create();
        [$child, $sibling] = MenuItem::factory()->count(2)->create(['parent_id' => $parent->id])->all();

        $this->deleteJson(route('admin.navigation.destroy', $child))
            ->assertRedirectToRoute('admin.navigation');

        $this->assertModelMissing($child);
        $this->assertModelExists($parent);
        $this->assertModelExists($sibling);
    });

    it('deletes a parent and all its children, including inactive children', function () {
        $parent = MenuItem::factory()->create();
        $activeChild = MenuItem::factory()->create(['parent_id' => $parent->id]);
        $inactiveChild = MenuItem::factory()->inactive()->create(['parent_id' => $parent->id]);
        $otherParent = MenuItem::factory()->create();
        $otherChild = MenuItem::factory()->create(['parent_id' => $otherParent->id]);

        $this->deleteJson(route('admin.navigation.destroy', $parent))
            ->assertRedirectToRoute('admin.navigation');

        $this->assertModelMissing($parent);
        $this->assertModelMissing($activeChild);
        $this->assertModelMissing($inactiveChild);
        $this->assertModelExists($otherParent);
        $this->assertModelExists($otherChild);
    });

    it('returns not found when editing, toggling, or deleting a missing item', function (string $method, string $route) {
        $this->json($method, route($route, 1))->assertNotFound();
    })->with([
        'edit' => ['PATCH', 'admin.navigation.update'],
        'status' => ['PATCH', 'admin.navigation.updateStatus'],
        'delete' => ['DELETE', 'admin.navigation.destroy'],
    ]);
});

it('resolves page links at request time and hides children of unavailable pages', function () {
    $this->travelTo('2030-01-01 12:00:00');
    $this->withoutVite()->actingAsAdmin();
    $this->artisan('app:build-admin-menu')->assertSuccessful();
    $page = Page::factory()->create(['slug' => 'contact']);
    $this->post(route('admin.navigation.create'), [
        'menu_name' => 'main', 'location' => 'header', 'text' => 'Contact', 'page_id' => $page->id, 'position' => 1,
    ])->assertRedirectToRoute('admin.navigation');
    $item = MenuItem::sole();
    $child = MenuItem::factory()->create(['parent_id' => $item->id, 'href' => '/blog']);
    $this->get('/')->assertInertia(fn (Assert $view) => $view->where('site.mainNavigation', []));
    $page->update(['published_at' => now()->addSecond()]);
    $this->get('/')->assertInertia(fn (Assert $view) => $view->where('site.mainNavigation', []));
    $this->travel(1)->second();
    $this->get('/')->assertInertia(fn (Assert $view) => $view->where("site.mainNavigation.{$item->id}.href", '/contact')
        ->where("site.mainNavigation.{$item->id}.children.{$child->id}.href", '/blog'));
    $page->update(['slug' => 'studio']);
    $this->get('/')->assertInertia(fn (Assert $view) => $view->where("site.mainNavigation.{$item->id}.href", '/studio'));
    $page->update(['published_at' => null]);
    $this->get('/')->assertInertia(fn (Assert $view) => $view->where('site.mainNavigation', []));
    $page->update(['published_at' => now()]);
    $page->delete();
    $this->get('/')->assertInertia(fn (Assert $view) => $view->where('site.mainNavigation', []));
    $this->patch(route('admin.navigation.update', $item), ['text' => 'Contact', 'href' => 'New Path'])->assertRedirect();
    expect($item->refresh()->href)->toBe('/new-path')->and($item->page_id)->toBeNull();
});

it('only permits accessible page selections and allows a restricted editor to retain a link', function () {
    $this->withoutVite()->actingAsAdmin();
    $item = MenuItem::factory()->create();
    $page = Page::factory()->create();
    $deleted = Page::factory()->trashed()->create();
    $url = route('admin.navigation.update', $item);
    $target = ['text' => 'Info', 'page_id' => $page->id];
    $this->patchJson($url, $target + ['href' => '/blog'])->assertInvalid('page_id');
    $this->patchJson($url, ['page_id' => $deleted->id] + $target)->assertInvalid('page_id');
    $this->patchJson($url, ['page_id' => 999] + $target)->assertInvalid('page_id');
    $this->patch($url, $target)->assertRedirect();
    expect($item->refresh()->href)->toBeNull()->and($item->page_id)->toBe($page->id);
    $user = User::factory()->withTwoFactor()->create(['permissions' => '0300']);
    $this->actingAs($user)->withSession(['auth.two_factor_user' => $user->id]);
    $this->get(route('admin.navigation'))->assertInertia(fn (Assert $view) => $view->where('pageOptions', []));
    $this->patchJson($url, ['page_id' => Page::factory()->create()->id] + $target)->assertInvalid('page_id');
    $this->patch($url, ['text' => 'Updated'] + $target)->assertRedirect();
    expect($item->refresh()->text)->toBe('Updated')->and($item->page_id)->toBe($page->id);
});
