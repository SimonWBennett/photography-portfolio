<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\GetUsersAction;
use App\Actions\Users\UpdatePermissionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePermissionsRequest;
use App\Http\Resources\PermissionResource;
use App\Models\User;
use App\Support\CollectionPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    public function index(Request $request, GetUsersAction $list): Response|AnonymousResourceCollection
    {
        $page = $list->handle();
        $users = PermissionResource::collection($page);

        return $request->expectsJson() ? $users : Inertia::render('admin/permissions/index', [
            'accounts' => $users->resolve($request),
            'pagination' => CollectionPagination::metadata($page),
        ]);
    }

    public function show(Request $request, User $user): Response|PermissionResource
    {
        $resource = new PermissionResource($user);

        return $request->expectsJson() ? $resource : Inertia::render('admin/permissions/show', ['account' => Inertia::always($resource->resolve($request))]);
    }

    public function update(UpdatePermissionsRequest $request, User $user, UpdatePermissionsAction $update): RedirectResponse
    {
        $update->handle($request->user(), $user, $request->assignments());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permissions updated.']);

        return to_route('admin.permissions.show', $user);
    }
}
