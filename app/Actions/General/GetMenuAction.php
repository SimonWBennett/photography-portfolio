<?php

namespace App\Actions\General;

use App\Enums\MenuLocation;
use App\Models\MenuItem;

final class GetMenuAction
{
    /**
     * @return array<int, array{id: int, text: string, href: string}>
     */
    public function handle(
        string $menuName,
        MenuLocation $location,
    ): array {
        return MenuItem::select('id', 'text', 'href')
            ->forMenu($menuName, $location)
            ->get()
            ->toArray();
    }
}
