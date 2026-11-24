<?php

namespace App\Http\Controllers\Admin;

use App\Actions\NavigationAdmin\CreateMenuItemAction;
use App\Actions\NavigationAdmin\GetAllMenusAction;
use App\Actions\NavigationAdmin\ReorderMenuItemsAction;
use App\Enums\MenuLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\General\CreateMenuItemRequest;
use App\Http\Requests\Admin\General\ReorderMenuItemsRequest;
use App\Http\Requests\Admin\General\UpdateMenuItemRequest;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NavigationController extends Controller
{
    public function index(GetAllMenusAction $getAllMenus): Response
    {
        return Inertia::render('admin/navigation/index', [
            'menuLocations' => MenuLocation::cases(),
            'menus' => $getAllMenus->handle(),
        ]);
    }

    public function create(CreateMenuItemRequest $request, CreateMenuItemAction $createMenuItem): RedirectResponse
    {
        $createMenuItem->handle([
            'menu_name' => $request->string('menu_name')->toString(),
            'location' => $request->string('location')->toString(),
            'text' => $request->string('text')->toString(),
            'href' => $request->string('href')->toString(),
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

    public function update(UpdateMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update($request->safe()->only(['text', 'href']));

        return to_route('admin.navigation');
    }

    public function updateStatus(UpdateMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $request->validate(['is_active' => 'required|boolean']);

        $menuItem->update(['is_active' => $request->boolean('is_active')]);

        return to_route('admin.navigation');
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        DB::transaction(function () use ($menuItem) {
            $item = MenuItem::query()->lockForUpdate()->findOrFail($menuItem->id);

            MenuItem::query()->where('parent_id', $item->id)->delete();
            $item->delete();
        }, 3);

        return to_route('admin.navigation');
    }
}
