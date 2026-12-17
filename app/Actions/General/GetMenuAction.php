<?php

namespace App\Actions\General;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Support\PageSlugs;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GetMenuAction
{
    public function __construct(private readonly PageSlugs $slugs) {}

    /**
     * @return array<int, array{id: int, text: string, href: string, position: int, children: array<int, mixed>}>
     */
    public function handle(
        string $menuName,
        MenuLocation $location,
    ): array {
        $links = MenuItem::select('id', 'text', 'href', 'page_id', 'position', 'parent_id')
            ->forMenu($menuName, $location)
            ->with(['page' => fn (BelongsTo $page) => $page->select('id', 'slug')->published()])
            ->get();

        $itemsByParent = $links->filter(fn (MenuItem $item): bool => $item->page_id === null
            || ($item->page !== null && ! $this->slugs->reserved($item->page->slug))
        )->groupBy('parent_id');

        $buildMenu = function (int $parentId) use ($itemsByParent, &$buildMenu): array {
            $items = [];

            foreach ($itemsByParent->get($parentId, []) as $item) {
                $items[$item->id] = [
                    'id' => $item->id,
                    'text' => $item->text,
                    'href' => $item->page?->publicUrl() ?? $item->href,
                    'position' => $item->position,
                    'children' => $buildMenu($item->id),
                ];
            }

            return $items;
        };

        return $buildMenu(0);
    }
}
