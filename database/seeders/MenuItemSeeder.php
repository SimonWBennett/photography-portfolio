<?php

namespace Database\Seeders;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        foreach (MenuLocation::cases() as $location) {
            $items = MenuItem::query()
                ->where('menu_name', 'main')
                ->where('location', $location->value);

            $missing = 4 - $items->count();
            if ($missing <= 0) {
                continue;
            }

            $position = (int) $items->max('position');

            for ($index = 1; $index <= $missing; $index++) {
                MenuItem::factory()->create([
                    'menu_name' => 'main',
                    'location' => $location,
                    'position' => $position + $index,
                ]);
            }
        }
    }
}
