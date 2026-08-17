<?php

namespace App\Actions\General;

use App\Enums\MenuLocation;
use App\Models\MenuItem;

class GetMenu
{
    public function __construct(
        public string $menuName,
        public MenuLocation $location,
    ) {}
    public function get(): array
    {
        $menuItems=  MenuItem::select('id', 'text', 'href')
            ->forMenu($this->menuName, $this->location)
            ->get();

        return $menuItems->toArray();
    }
}
