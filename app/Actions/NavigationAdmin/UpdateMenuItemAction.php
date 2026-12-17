<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;

class UpdateMenuItemAction
{
    /** @param  array{text?: string, href?: ?string, page_id?: ?int, is_active?: bool}  $attributes */
    public function handle(MenuItem $menuItem, array $attributes): void
    {
        $menuItem->update($attributes);
    }
}
