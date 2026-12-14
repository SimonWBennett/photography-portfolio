<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\DeleteImagesAction;
use App\Actions\Images\GetImagesAction;
use App\Actions\Images\ImageUploadAction;
use App\Actions\Images\UpdateImageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Images\DeleteSelectedImagesRequest;
use App\Http\Requests\Admin\Images\IndexImagesRequest;
use App\Http\Requests\Admin\Images\StoreImageRequest;
use App\Http\Requests\Admin\Images\UpdateImageRequest;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ImageController extends Controller
{
    public function index(IndexImagesRequest $request, GetImagesAction $getImagesAction): Response
    {
        $images = $getImagesAction->getAllImages();

        return Inertia::render('admin/photos/index', [
            'images' => $images,
            'showLastPage' => $request->validated('page') === 'last',
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/photos/upload');
    }

    public function edit(Image $image, GetImagesAction $getImagesAction): Response
    {
        return Inertia::render('admin/photos/edit', [
            'image' => $getImagesAction->getImageForEdit($image),
        ]);
    }

    public function delete(Image $image, DeleteImagesAction $deleteImagesAction): RedirectResponse
    {
        $deleteImagesAction->deleteImage($image);

        return to_route('admin.photos.index');
    }

    public function deleteSelected(DeleteSelectedImagesRequest $request, DeleteImagesAction $deleteImagesAction): RedirectResponse
    {
        $deleteImagesAction->deleteSelectedImages($request->validated('slugs'));

        return to_route('admin.photos.index');
    }

    public function update(UpdateImageRequest $request, Image $image, UpdateImageAction $updateImageAction): RedirectResponse
    {
        $validated = $request->validated();

        $updateImageAction->handle(
            image: $image,
            title: $validated['title'],
            altText: $validated['alt_text'] ?? null,
            caption: $validated['caption'] ?? null,
            uploadedFile: $validated['image'] ?? null,
        );

        return to_route('admin.photos.index');
    }

    public function store(StoreImageRequest $request, ImageUploadAction $imageUpload): RedirectResponse
    {
        $validated = $request->validated();

        $imageUpload->stageImageFile(
            uploadedFile: $request->file('image'),
            title: $validated['title'],
            altText: $validated['alt_text'] ?? null,
            caption: $validated['caption'] ?? null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $validated['title'].' saved successfully',
        ]);

        return to_route('admin.photos.index', ['page' => 'last']);
    }
}
