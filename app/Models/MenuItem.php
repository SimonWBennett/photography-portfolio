<?php

namespace App\Models;

use App\Enums\MenuLocation;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'menu_name',
    'location',
    'text',
    'href',
    'page_id',
    'position',
    'parent_id',
    'is_active',
])]

class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    protected function casts(): array
    {
        return [
            'location' => MenuLocation::class,
            'is_active' => 'boolean',
            'parent_id' => 'integer',
            'page_id' => 'integer',
        ];
    }

    /**
     * @param  Builder<MenuItem>  $query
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
