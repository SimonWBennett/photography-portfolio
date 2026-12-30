<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Users\AccountSuspensionAction;
use App\Actions\Users\GetUsersAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Actions\Users\UpdateUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RevokeSessionsRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Support\CollectionPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request, GetUsersAction $list): Response|AnonymousResourceCollection
    {
        $page = $list->handle();
        $users = AdminUserResource::collection($page);

        return $request->expectsJson() ? $users : Inertia::render('admin/users/index', [
            'users' => $users->resolve($request),
            'pagination' => CollectionPagination::metadata($page),
        ]);
    }

    public function show(Request $request, User $user): Response|AdminUserResource
    {
        $resource = new AdminUserResource($user);

        return $request->expectsJson() ? $resource : Inertia::render('admin/users/show', [
            'account' => Inertia::always($resource->resolve($request)),
            'editable' => Inertia::always($request->user()->can('update', $user)),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $update): RedirectResponse
    {
        $update->handle($request->user(), $user, $request->userData());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'User updated.']);

        return to_route('admin.users.show', $user);
    }

    public function revokeSessions(RevokeSessionsRequest $request, User $user, RevokeSessionsAction $revoke): RedirectResponse
    {
        $revoke->handle($request->user(), $user);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('All sessions revoked.')]);

        return to_route('admin.users.show', $user);
    }

    public function suspend(Request $request, User $user, AccountSuspensionAction $suspension): RedirectResponse
    {
        $suspension->handle($request->user(), $user, true);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Account suspended.')]);

        return to_route('admin.users.show', $user);
    }

    public function reactivate(Request $request, User $user, AccountSuspensionAction $suspension): RedirectResponse
    {
        $suspension->handle($request->user(), $user, false);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Account reactivated.')]);

        return to_route('admin.users.show', $user);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/create', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(StoreUserRequest $request, CreateNewUser $createUser): RedirectResponse
    {
        $createUser->createValidated($request->userData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User added.')]);

        return to_route('admin.users.create');
    }
}
