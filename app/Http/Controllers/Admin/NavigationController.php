<?php

namespace App\Http\Controllers\Admin;

use App\Actions\NavigationAdmin\CreateMenuItemAction;
use App\Actions\NavigationAdmin\GetAllMenusAction;
use App\Enums\MenuLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateMenuItemRequest;
use Illuminate\Http\RedirectResponse;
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
}
