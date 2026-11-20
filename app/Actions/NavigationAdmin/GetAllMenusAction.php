<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;

class GetAllMenusAction
{
    /** @return array<string, array<array-key, array<string, MenuItem>>> */
    public function handle(): array
    {
        $menuItems = MenuItem::query()->orderBy('position')->orderBy('id')->get();

        $menus = [];

        foreach ($menuItems as $menuItem) {
            $itemIndex = $menuItem->parent_id.'_'.$menuItem->position.'_'.$menuItem->id;
            $menus[$menuItem->location->value][$menuItem->menu_name][$itemIndex] = $menuItem;
        }

        ksort($menus);

        return $menus;
    }
}
