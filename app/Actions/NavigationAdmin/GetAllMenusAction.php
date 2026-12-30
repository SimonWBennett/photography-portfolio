<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;

class GetAllMenusAction
{
    /** @return array<string, array<array-key, array<string, MenuItem>>> */
    public function handle(bool $includePages = false): array
    {
        $menuItems = MenuItem::query()
            ->when($includePages, fn ($query) => $query->with('page:id,title,slug,published_at'))
            ->orderBy('position')->orderBy('id')->get();

        $menus = [];

        foreach ($menuItems as $menuItem) {
            $itemIndex = $menuItem->parent_id.'_'.$menuItem->position.'_'.$menuItem->id;
            $menus[$menuItem->location->value][$menuItem->menu_name][$itemIndex] = $menuItem;
        }

        ksort($menus);

        return $menus;
    }
}
