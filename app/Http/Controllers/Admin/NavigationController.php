<?php

namespace App\Http\Controllers\Admin;

use App\Actions\NavigationAdmin\CreateMenuItemAction;
use App\Actions\NavigationAdmin\DeleteMenuItemAction;
use App\Actions\NavigationAdmin\GetAllMenusAction;
use App\Actions\NavigationAdmin\ReorderMenuItemsAction;
use App\Actions\NavigationAdmin\UpdateMenuItemAction;
use App\Actions\Pages\GetPagesAction;
use App\Enums\MenuLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\General\CreateMenuItemRequest;
use App\Http\Requests\Admin\General\ReorderMenuItemsRequest;
use App\Http\Requests\Admin\General\UpdateMenuItemRequest;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NavigationController extends Controller
{
    public function index(Request $request, GetAllMenusAction $getAllMenus, GetPagesAction $getPages): Response
    {
        $menus = [];

        foreach ($getAllMenus->handle() as $location => $groups) {
            foreach ($groups as $name => $items) {
                $menus[$location][$name] = MenuItemResource::collection($items)->resolve();
            }
        }

        return Inertia::render('admin/navigation/index', [
            'menuLocations' => MenuLocation::cases(),
            'menus' => $menus,
            'pageOptions' => $request->user()->can('pages.read') ? $getPages->options()->resolve() : [],
        ]);
    }

    public function create(CreateMenuItemRequest $request, CreateMenuItemAction $createMenuItem): RedirectResponse
    {
        $createMenuItem->handle([
            'menu_name' => $request->string('menu_name')->toString(),
            'location' => $request->string('location')->toString(),
            'text' => $request->string('text')->toString(),
            ...$request->target(),
            'position' => $request->integer('position'),
            'parent_id' => $request->integer('parent_id'),
        ]);

        return to_route('admin.navigation');
    }

    public function reorder(ReorderMenuItemsRequest $request, ReorderMenuItemsAction $reorderMenuItems): RedirectResponse
    {
        $reorderMenuItems->handle($request->validated('items'));

        return to_route('admin.navigation');
    }

    public function update(UpdateMenuItemRequest $request, MenuItem $menuItem, UpdateMenuItemAction $updateMenuItem): RedirectResponse
    {
        $updateMenuItem->handle($menuItem, ['text' => $request->validated('text'), ...$request->target()]);

        return to_route('admin.navigation');
    }

    public function updateStatus(UpdateMenuItemRequest $request, MenuItem $menuItem, UpdateMenuItemAction $updateMenuItem): RedirectResponse
    {
        $updateMenuItem->handle($menuItem, ['is_active' => (bool) $request->validated('is_active')]);

        return to_route('admin.navigation');
    }

    public function destroy(MenuItem $menuItem, DeleteMenuItemAction $deleteMenuItem): RedirectResponse
    {
        $deleteMenuItem->handle($menuItem);

        return to_route('admin.navigation');
    }
}
