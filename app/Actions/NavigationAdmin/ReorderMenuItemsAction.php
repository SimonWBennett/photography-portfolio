<?php

namespace App\Actions\NavigationAdmin;

use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderMenuItemsAction
{
    /** @param non-empty-list<array{id: int, position: int}> $items */
    public function handle(array $items): void
    {
        $positions = array_column($items, 'position');
        sort($positions);

        if ($positions !== range(1, count($items))) {
            throw ValidationException::withMessages([
                'items' => 'Menu positions must run consecutively from 1.',
            ]);
        }

        DB::transaction(function () use ($items) {
            $anchor = MenuItem::query()->find($items[0]['id']);

            if ($anchor === null) {
                throw ValidationException::withMessages([
                    'items' => 'The menu group has changed. Review its items and try again.',
                ]);
            }

            if ($anchor->parent_id !== 0) {
                $parent = MenuItem::query()
                    ->where('parent_id', 0)
                    ->where('menu_name', $anchor->menu_name)
                    ->where('location', $anchor->location->value)
                    ->lockForUpdate()
                    ->find($anchor->parent_id);

                if ($parent === null) {
                    throw ValidationException::withMessages([
                        'items' => 'The parent menu item is no longer available in this menu.',
                    ]);
                }
            }

            $group = MenuItem::query()
                ->where('menu_name', $anchor->menu_name)
                ->where('location', $anchor->location->value)
                ->where('parent_id', $anchor->parent_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $submittedIds = array_column($items, 'id');
            sort($submittedIds);

            if ($group->keys()->all() !== $submittedIds) {
                throw ValidationException::withMessages([
                    'items' => 'The menu group has changed. Review its items and try again.',
                ]);
            }

            foreach ($items as $item) {
                $group->get($item['id'])?->update(['position' => $item['position']]);
            }
        }, 3);
    }
}
