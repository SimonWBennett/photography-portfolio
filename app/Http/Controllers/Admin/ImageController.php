<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\DeleteImagesAction;
use App\Actions\Images\GetImagesAction;
use App\Actions\Images\ImageUploadAction;
use App\Actions\Images\UpdateImageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Images\DeleteSelectedImagesRequest;
use App\Http\Requests\Admin\Images\SaveImageRequest;
use App\Models\Image;
use App\Support\ImageChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImageController extends Controller
{
    public function index(GetImagesAction $getImagesAction): Response
    {
        return Inertia::render('admin/photos/index', [
            'imageChannel' => Inertia::always(ImageChannel::name()),
            'images' => fn () => $getImagesAction->paginate(),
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

    public function delete(Request $request, Image $image, DeleteImagesAction $deleteImagesAction): RedirectResponse
    {
        $deleteImagesAction->deleteImage($image, $request->user());

        return to_route('admin.photos.index', request()->only('page'));
    }

    public function deleteSelected(DeleteSelectedImagesRequest $request, DeleteImagesAction $deleteImagesAction): RedirectResponse
    {
        $deleteImagesAction->deleteSelectedImages($request->validated('slugs'), $request->user());

        return to_route('admin.photos.index', request()->only('page'));
    }

    public function update(SaveImageRequest $request, Image $image, UpdateImageAction $updateImageAction): RedirectResponse
    {
        $validated = $request->validated();

        $updateImageAction->handle(
            image: $image,
            title: $validated['title'],
            altText: $validated['alt_text'] ?? null,
            caption: $validated['caption'] ?? null,
            uploadedFile: $validated['image'] ?? null,
            submittedBy: $request->user()->id,
        );

        return to_route('admin.photos.index');
    }

    public function store(SaveImageRequest $request, ImageUploadAction $imageUpload): RedirectResponse
    {
        $validated = $request->validated();

        $imageUpload->stageImageFile(
            uploadedFile: $request->file('image'),
            title: $validated['title'],
            altText: $validated['alt_text'] ?? null,
            caption: $validated['caption'] ?? null,
            submittedBy: $request->user()->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $validated['title'].' saved successfully',
        ]);

        return to_route('admin.photos.index', ['page' => 'last']);
    }
}
