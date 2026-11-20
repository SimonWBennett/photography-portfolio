<?php

use App\Models\MenuItem;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('saves every top-level position without modifying children or other menus and locations', function () {
    $first = MenuItem::factory()->create(['position' => 1]);
    $second = MenuItem::factory()->inactive()->create(['position' => 2]);
    $child = MenuItem::factory()->create(['parent_id' => $first->id, 'position' => 4]);
    $otherMenu = MenuItem::factory()->create(['menu_name' => 'secondary', 'position' => 5]);
    $footer = MenuItem::factory()->footer()->create(['position' => 6]);

    $this->patchJson(route('admin.navigation.reorder'), [
        'items' => [
            ['id' => $first->id, 'position' => 2],
            ['id' => $second->id, 'position' => 1],
        ],
    ])->assertRedirectToRoute('admin.navigation');

    expect($second->refresh()->position)->toBe(1)
        ->and($second->is_active)->toBeFalse()
        ->and($first->refresh()->position)->toBe(2)
        ->and($child->refresh()->position)->toBe(4)
        ->and($child->parent_id)->toBe($first->id)
        ->and($otherMenu->refresh()->position)->toBe(5)
        ->and($footer->refresh()->position)->toBe(6);
});

it('saves the order of siblings without changing either parent or children of another parent', function () {
    $parent = MenuItem::factory()->create(['position' => 1]);
    $otherParent = MenuItem::factory()->create(['position' => 2]);
    $first = MenuItem::factory()->create(['parent_id' => $parent->id, 'position' => 4]);
    $second = MenuItem::factory()->create(['parent_id' => $parent->id, 'position' => 4]);
    $otherChild = MenuItem::factory()->create(['parent_id' => $otherParent->id, 'position' => 3]);

    $this->patchJson(route('admin.navigation.reorder'), [
        'items' => [
            ['id' => $second->id, 'position' => 1],
            ['id' => $first->id, 'position' => 2],
        ],
    ])->assertRedirectToRoute('admin.navigation');

    expect($second->refresh()->position)->toBe(1)
        ->and($first->refresh()->position)->toBe(2)
        ->and($second->parent_id)->toBe($parent->id)
        ->and($first->parent_id)->toBe($parent->id)
        ->and($parent->refresh()->position)->toBe(1)
        ->and($otherParent->refresh()->position)->toBe(2)
        ->and($otherChild->refresh()->position)->toBe(3);
});

it('rejects malformed reorder request data', function (array $payload, string $error) {
    $item = MenuItem::factory()->create(['position' => 4]);

    $this->patchJson(route('admin.navigation.reorder'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);

    expect($item->refresh()->position)->toBe(4);
})->with([
    'missing list' => [[], 'items'],
    'empty list' => [['items' => []], 'items'],
    'associative list' => [['items' => ['row' => ['id' => 1, 'position' => 1]]], 'items'],
    'non-array row' => [['items' => [1]], 'items.0'],
    'extra row attribute' => [['items' => [['id' => 1, 'position' => 1, 'parent_id' => 0]]], 'items.0'],
    'missing ID' => [['items' => [['position' => 1]]], 'items.0.id'],
    'string ID' => [['items' => [['id' => '1', 'position' => 1]]], 'items.0.id'],
    'zero ID' => [['items' => [['id' => 0, 'position' => 1]]], 'items.0.id'],
    'missing position' => [['items' => [['id' => 1]]], 'items.0.position'],
    'fractional position' => [['items' => [['id' => 1, 'position' => 1.5]]], 'items.0.position'],
    'zero position' => [['items' => [['id' => 1, 'position' => 0]]], 'items.0.position'],
    'oversized position' => [['items' => [['id' => 1, 'position' => 65536]]], 'items.0.position'],
    'duplicate ID' => [['items' => [['id' => 1, 'position' => 1], ['id' => 1, 'position' => 2]]], 'items.0.id'],
    'duplicate position' => [['items' => [['id' => 1, 'position' => 1], ['id' => 2, 'position' => 1]]], 'items.0.position'],
]);

it('rejects incomplete, stale, and mixed groups without writing any positions', function (string $scenario) {
    $parent = MenuItem::factory()->create(['position' => 4]);
    $otherParent = MenuItem::factory()->create(['position' => 5]);
    $child = MenuItem::factory()->create(['parent_id' => $parent->id, 'position' => 5]);
    $otherChild = MenuItem::factory()->create(['parent_id' => $otherParent->id, 'position' => 6]);
    $footer = MenuItem::factory()->footer()->create(['position' => 7]);
    $otherMenu = MenuItem::factory()->create(['menu_name' => 'secondary', 'position' => 8]);
    $orphan = MenuItem::factory()->create(['parent_id' => $otherMenu->id + 100, 'position' => 9]);
    $grandchild = MenuItem::factory()->create(['parent_id' => $child->id, 'position' => 10]);
    $misplacedChild = MenuItem::factory()->create(['parent_id' => $footer->id, 'position' => 11]);
    $missingId = $misplacedChild->id + 1;
    $before = MenuItem::query()->orderBy('id')->pluck('position', 'id')->all();

    $ids = match ($scenario) {
        'incomplete' => [$parent->id],
        'mixed levels' => [$parent->id, $child->id],
        'different parents' => [$child->id, $otherChild->id],
        'different locations' => [$parent->id, $footer->id],
        'different menus' => [$parent->id, $otherMenu->id],
        'missing anchor' => [$missingId, $parent->id],
        'missing member' => [$parent->id, $missingId],
        'missing parent' => [$orphan->id],
        'non-root parent' => [$grandchild->id],
        'parent from another location' => [$misplacedChild->id],
        'position gap' => [$parent->id, $otherParent->id],
    };

    $items = array_map(
        fn (int $id, int $index) => ['id' => $id, 'position' => $index + ($scenario === 'position gap' ? 2 : 1)],
        $ids,
        array_keys($ids),
    );

    $this->patchJson(route('admin.navigation.reorder'), ['items' => $items])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    expect(MenuItem::query()->orderBy('id')->pluck('position', 'id')->all())->toBe($before);
})->with([
    'incomplete',
    'mixed levels',
    'different parents',
    'different locations',
    'different menus',
    'missing anchor',
    'missing member',
    'missing parent',
    'non-root parent',
    'parent from another location',
    'position gap',
]);

it('redirects an Inertia reorder with a validation error when the group changed', function () {
    $first = MenuItem::factory()->create(['position' => 1]);
    MenuItem::factory()->create(['position' => 2]);

    $this->from(route('admin.navigation'))
        ->patch(route('admin.navigation.reorder'), [
            'items' => [['id' => $first->id, 'position' => 1]],
        ], ['X-Inertia' => 'true'])
        ->assertStatus(303)
        ->assertRedirectToRoute('admin.navigation')
        ->assertSessionHasErrors('items');
});
