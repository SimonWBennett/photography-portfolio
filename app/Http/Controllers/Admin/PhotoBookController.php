<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteEditorialResourceAction;
use App\Actions\Images\GetImagesAction;
use App\Actions\PhotoBooks\GetPhotoBookAction;
use App\Actions\PhotoBooks\GetPhotoBooksAction;
use App\Actions\PhotoBooks\SavePhotoBookAction;
use App\Actions\PhotoBooks\UpdatePhotoBookAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PhotoBooks\CreatePhotoBookRequest;
use App\Http\Requests\Admin\PhotoBooks\UpdatePhotoBookRequest;
use App\Models\PhotoBook;
use App\Support\TitleSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PhotoBookController extends Controller
{
    public function index(GetPhotoBooksAction $getPhotoBooks): Response
    {
        $photoBooks = $getPhotoBooks->handle();

        return Inertia::render('admin/photobooks/index', [
            'photoBooks' => $photoBooks,
        ]);
    }

    public function create(GetImagesAction $getImages): Response
    {
        return Inertia::render(
            'admin/photobooks/create',
            [
                'search' => fn () => request()->string('search')->toString(),
                'images' => fn () => request()->user()->can('images.read') ? $getImages->paginate(selector: true) : null,
                'previewSlug' => Inertia::optional(function () {
                    $title = request()->string('title')->limit(255, '')->toString();

                    return ['title' => $title, 'slug' => TitleSlug::from($title)];
                }),
            ]
        );
    }

    public function store(CreatePhotoBookRequest $request, SavePhotoBookAction $savePhotoBook): RedirectResponse
    {
        $savePhotoBook->handle($request->photoBookData(), $request->user());

        return to_route('admin.photo-books.index');
    }

    public function edit(PhotoBook $photoBook, GetPhotoBookAction $getPhotoBook, GetImagesAction $getImages): Response
    {
        return Inertia::render('admin/photobooks/edit', [
            'photoBook' => fn () => $getPhotoBook->handle($photoBook),
            'slug' => $photoBook->slug,
            'search' => fn () => request()->string('search')->toString(),
            'images' => fn () => request()->user()->can('images.read') ? $getImages->paginate(selector: true) : null,
            'saveUrl' => route('admin.photo-books.update', $photoBook, absolute: false),
        ]);
    }

    public function destroy(Request $request, PhotoBook $photoBook, DeleteEditorialResourceAction $delete): RedirectResponse
    {
        $delete->handle($request->user(), $photoBook);

        return to_route('admin.photo-books.index');
    }

    public function update(UpdatePhotoBookRequest $request, PhotoBook $photoBook, UpdatePhotoBookAction $updatePhotoBook): RedirectResponse
    {
        $updatePhotoBook->handle($photoBook, $request->photoBookData(), $request->user()->can('images.read'), $request->user());

        return to_route('admin.photo-books.index');
    }
}
