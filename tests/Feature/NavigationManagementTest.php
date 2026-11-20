<?php

use App\Models\MenuItem;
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
        $this->actingAs(User::factory()->create());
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
