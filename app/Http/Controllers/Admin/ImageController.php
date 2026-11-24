<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\DeleteImagesAction;
use App\Actions\Images\GetImagesAction;
use App\Actions\Images\ImageUploadAction;
use App\Actions\Images\UpdateImageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Images\StoreImageRequest;
use App\Http\Requests\Admin\Images\UpdateImageRequest;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImageController extends Controller
{
    public function index(Request $request, GetImagesAction $getImagesAction): Response
    {
        $images = $getImagesAction::getAllImages();

        return Inertia::render('admin/photos/index', [
            'images' => $images,
            'showLastPage' => $request->query('page') === 'last',
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/photos/upload');
    }

    public function edit(Image $image, GetImagesAction $getImagesAction): Response
    {
        return Inertia::render('admin/photos/edit', [
            'image' => $getImagesAction::getImageForEdit($image),
        ]);
    }

    public function delete(Image $image, DeleteImagesAction $deleteImagesAction): RedirectResponse
    {
        $deleteImagesAction::deleteImage($image);

        return to_route('admin.photos.index');
    }

    public function deleteSelected(Request $request, DeleteImagesAction $deleteImagesAction): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:images,id'],
        ]);

        $deleteImagesAction::deleteSelectedImages($validated['ids']);

        return to_route('admin.photos.index');
    }

    public function update(UpdateImageRequest $request, Image $image, UpdateImageAction $updateImageAction): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            ImageUploadAction::for(
                uploadedFile: $request->file('image'),
                title: $validated['title'],
                altText: $validated['alt_text'] ?? null,
                caption: $validated['caption'] ?? null,
            )->stageImageFile($image);
        } else {
            $updateImageAction::updateMetadata(
                image: $image,
                title: $validated['title'],
                altText: $validated['alt_text'] ?? null,
                caption: $validated['caption'] ?? null,
            );
        }

        return to_route('admin.photos.index');
    }

    public function store(StoreImageRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        ImageUploadAction::for(
            uploadedFile: $request->file('image'),
            title: $validated['title'],
            altText: $validated['alt_text'] ?? null,
            caption: $validated['caption'] ?? null,
        )->stageImageFile();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $validated['title'].' saved successfully',
        ]);

        return to_route('admin.photos.index', ['page' => 'last']);
    }
}
