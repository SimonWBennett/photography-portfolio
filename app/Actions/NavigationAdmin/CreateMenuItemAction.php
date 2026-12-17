<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateMenuItemAction
{
    /**
     * @param  array{menu_name: string, location: string, text: string, href?: ?string, page_id?: ?int, position: int, parent_id: int}  $menuItem
     */
    public function handle(array $menuItem): void
    {
        DB::transaction(function () use ($menuItem) {
            if ($menuItem['parent_id'] !== 0) {
                $parent = MenuItem::query()
                    ->whereKey($menuItem['parent_id'])
                    ->where('parent_id', 0)
                    ->where('menu_name', $menuItem['menu_name'])
                    ->where('location', $menuItem['location'])
                    ->lockForUpdate()
                    ->first();

                if ($parent === null) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'The parent menu item is no longer available.',
                    ]);
                }
            }

            MenuItem::create($menuItem);
        }, 3);
    }
}
