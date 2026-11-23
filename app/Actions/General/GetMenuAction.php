<?php

namespace App\Actions\General;

use App\Enums\MenuLocation;
use App\Models\MenuItem;

final class GetMenuAction
{
    /**
     * @return array<int, array{id: int, text: string, href: string, position: int, children: array<int, mixed>}>
     */
    public function handle(
        string $menuName,
        MenuLocation $location,
    ): array {
        $itemsByParent = MenuItem::select('id', 'text', 'href', 'position', 'parent_id')
            ->forMenu($menuName, $location)
            ->get()
            ->groupBy('parent_id');

        $buildMenu = function (int $parentId) use ($itemsByParent, &$buildMenu): array {
            $items = [];

            foreach ($itemsByParent->get($parentId, []) as $item) {
                $items[$item->id] = [
                    'id' => $item->id,
                    'text' => $item->text,
                    'href' => $item->href,
                    'position' => $item->position,
                    'children' => $buildMenu($item->id),
                ];
            }

            return $items;
        };

        return $buildMenu(0);
    }
}
