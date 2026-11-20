<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;

class CreateMenuItemAction
{
    /**
     * @param  array{menu_name: string, location: string, text: string, href: string, position: int, parent_id: int}  $menuItem
     */
    public function handle(array $menuItem): void
    {
        MenuItem::create($menuItem);
    }
}
