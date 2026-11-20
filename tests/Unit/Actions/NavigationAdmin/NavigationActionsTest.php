<?php

use App\Actions\NavigationAdmin\CreateMenuItemAction;
use App\Actions\NavigationAdmin\ReorderMenuItemsAction;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

it('refuses to create a child when its parent disappears after validation', function () {
    $parent = MenuItem::factory()->create();
    $parent->delete();

    expect(fn () => app(CreateMenuItemAction::class)->handle([
        'menu_name' => 'main',
        'location' => 'header',
        'text' => 'Would be orphaned',
        'href' => '/orphan',
        'position' => 1,
        'parent_id' => $parent->id,
    ]))->toThrow(ValidationException::class, 'The parent menu item is no longer available.');

    $this->assertDatabaseEmpty('menu_items');
});

it('rolls back earlier position changes when a later write fails', function () {
    $first = MenuItem::factory()->create(['position' => 1]);
    $second = MenuItem::factory()->create(['position' => 2]);

    Event::listen('eloquent.updating: '.MenuItem::class, function (MenuItem $item) use ($second) {
        if ($item->id === $second->id) {
            throw new RuntimeException('Simulated position write failure.');
        }
    });

    expect(fn () => app(ReorderMenuItemsAction::class)->handle([
        ['id' => $first->id, 'position' => 2],
        ['id' => $second->id, 'position' => 1],
    ]))->toThrow(RuntimeException::class, 'Simulated position write failure.');

    expect($first->refresh()->position)->toBe(1)
        ->and($second->refresh()->position)->toBe(2);
});
