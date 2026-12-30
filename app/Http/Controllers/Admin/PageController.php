<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\GetImagesAction;
use App\Actions\Pages\DeletePageAction;
use App\Actions\Pages\GetPagesAction;
use App\Actions\Pages\SavePageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Pages\SavePageRequest;
use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PageController extends Controller
{
    public function index(GetPagesAction $getPages): InertiaResponse
    {
        Gate::authorize('viewAny', Page::class);

        return Inertia::render('admin/pages/index', [
            'pages' => $getPages->handle(),
        ]);
    }

    public function create(Request $request, GetImagesAction $getImages): InertiaResponse|PageResource
    {
        Gate::authorize('create', Page::class);

        return $request->expectsJson()
            ? new PageResource(new Page)
            : Inertia::render('admin/pages/create', [
                'images' => Inertia::optional(fn () => $request->user()->can('images.read') ? $getImages->paginate(selector: true, requireMedia: true) : null),
            ]);
    }

    public function store(SavePageRequest $request, SavePageAction $save): RedirectResponse|PageResource
    {
        $page = $save->handle(new Page, $request->pageData(), $request->user());

        return $request->expectsJson()
            ? new PageResource($page)
            : to_route('admin.pages.index');
    }

    public function show(Request $request, Page $page): InertiaResponse|PageResource
    {
        $resource = new PageResource($page);

        return $request->expectsJson()
            ? $resource
            : Inertia::render('admin/pages/show', ['page' => $resource->resolve($request)]);
    }

    public function edit(Request $request, Page $page, GetImagesAction $getImages): InertiaResponse|PageResource
    {
        $resource = new PageResource($page);

        return $request->expectsJson()
            ? $resource
            : Inertia::render('admin/pages/edit', [
                'page' => $resource->toArray($request),
                'images' => Inertia::optional(fn () => $request->user()->can('images.read') ? $getImages->paginate(selector: true, requireMedia: true) : null),
            ]);
    }

    public function update(SavePageRequest $request, Page $page, SavePageAction $save): RedirectResponse|PageResource
    {
        $page = $save->handle($page, $request->pageData(), $request->user(), preservePublication: ! $request->safe()->has('published_at'));

        return $request->expectsJson()
            ? new PageResource($page)
            : to_route('admin.pages.index');
    }

    public function destroy(Request $request, Page $page, DeletePageAction $delete): RedirectResponse|Response
    {
        $delete->handle($page, $request->user());

        return $request->expectsJson()
            ? response()->noContent()
            : to_route('admin.pages.index');
    }
}
