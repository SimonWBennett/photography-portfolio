<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\GetImagesAction;
use App\Actions\PhotoBooks\GetPhotoBookAction;
use App\Actions\PhotoBooks\GetPhotoBooksAction;
use App\Actions\PhotoBooks\SavePhotoBookAction;
use App\Actions\PhotoBooks\UpdatePhotoBookAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PhotoBooks\CreatePhotoBookRequest;
use App\Http\Requests\Admin\PhotoBooks\EditPhotoBookRequest;
use App\Http\Requests\Admin\PhotoBooks\UpdatePhotoBookRequest;
use Illuminate\Http\RedirectResponse;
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
        $images = $getImages->getAllImages();

        return Inertia::render(
            'admin/photobooks/create',
            [
                'images' => $images,
            ]
        );
    }

    public function store(CreatePhotoBookRequest $request, SavePhotoBookAction $savePhotoBook): RedirectResponse
    {
        $savePhotoBook->handle($request->photoBookData());

        return to_route('admin.photo-books.index');
    }

    public function edit(EditPhotoBookRequest $request, GetPhotoBookAction $getPhotoBook, GetImagesAction $getImages): Response
    {
        $slug = $request->validated('slug');

        return Inertia::render('admin/photobooks/edit', [
            'photoBook' => $getPhotoBook->handle($slug),
            'slug' => $slug,
            'images' => $getImages->getAllImages(),
            'saveUrl' => route('admin.photo-books.update', ['slug' => $slug], absolute: false),
        ]);
    }

    public function update(UpdatePhotoBookRequest $request, string $slug, UpdatePhotoBookAction $updatePhotoBook): RedirectResponse
    {
        $updatePhotoBook->handle($slug, $request->photoBookData());

        return to_route('admin.photo-books.index');
    }
}
