<?php

namespace App\Models;

use App\Enums\MenuLocation;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'menu_name',
    'location',
    'text',
    'href',
    'position',
    'is_active',
])]

class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'location' => MenuLocation::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param Builder $query
     * @param string $menuName
     * @param MenuLocation $location
     * @return void
     */
    #[Scope]
    protected function forMenu(
        Builder $query,
        string $menuName,
        MenuLocation $location,
    ): void {
        $query
            ->where('menu_name', $menuName)
            ->where('location', $location->value)
            ->where('is_active', true)
            ->orderBy('position');
    }
}
