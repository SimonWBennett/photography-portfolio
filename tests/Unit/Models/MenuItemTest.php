<?php

use App\Enums\MenuLocation;
use App\Models\MenuItem;

it('casts the location and active status', function () {
    $menuItem = MenuItem::factory()->create([
        'location' => 'header',
        'is_active' => '1',
    ]);

    expect($menuItem->location)->toBe(MenuLocation::Header)
        ->and($menuItem->is_active)->toBeTrue();
});

it('returns active items for the requested menu in the right order', function () {
    for ($i = 0; $i < 10; $i++) {
        MenuItem::factory()->create([
            'menu_name' => $i <= 4 ? 'main' : 'footer',
            'location' => $i <= 4 ? MenuLocation::Header : MenuLocation::Footer,
            'position' => $i % 5,
        ]);
    }
    MenuItem::factory()->create([
        'menu_name' => 'main',
        'location' => MenuLocation::Header,
        'is_active' => false,
        'position' => 5,
    ]);

    MenuItem::factory()->create([
        'menu_name' => 'main',
        'location' => MenuLocation::Footer,
        'is_active' => true,
        'position' => 6,
    ]);

    MenuItem::factory()->create([
        'menu_name' => 'footer',
        'location' => MenuLocation::Header,
        'is_active' => true,
        'position' => 6,
    ]);

    $headerMenuItems = MenuItem::query()->forMenu('main', MenuLocation::Header)->get();
    $footerMenuItems = MenuItem::query()->forMenu('footer', MenuLocation::Footer)->get();

    expect($headerMenuItems->pluck('position')->all())->toBe([0, 1, 2, 3, 4])
        ->and($footerMenuItems->pluck('position')->all())->toBe([0, 1, 2, 3, 4]);
});
