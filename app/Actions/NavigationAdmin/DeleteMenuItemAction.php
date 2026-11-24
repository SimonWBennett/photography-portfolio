<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;

class DeleteMenuItemAction
{
    public function handle(MenuItem $menuItem): void
    {
        DB::transaction(function () use ($menuItem) {
            $item = MenuItem::query()->lockForUpdate()->findOrFail($menuItem->id);

            MenuItem::query()->where('parent_id', $item->id)->delete();
            $item->delete();
        }, 3);
    }
}
