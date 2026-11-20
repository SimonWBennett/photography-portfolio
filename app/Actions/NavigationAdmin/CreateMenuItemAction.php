<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;

class CreateMenuItemAction
{
    public function handle(array $menuItem): void
    {
        MenuItem::create($menuItem);
    }
}
