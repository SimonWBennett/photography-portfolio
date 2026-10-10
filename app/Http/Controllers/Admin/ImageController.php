<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\ImageUploadAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreImageRequest;
use App\Http\Requests\UpdateImageRequest;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ImageController extends Controller
{
    public function index(): Response
    {
        $images = Image::query()
            ->with('media')
            ->get()
            ->map(function (Image $image): array {
                $media = $image->getFirstMedia('images');
                $thumbnail = $media?->hasGeneratedConversion('thumbnail')
                    ? $media->getFullUrl('thumbnail')
                    : null;

                return [
                    'id' => $image->id,
                    'title' => $image->title,
                    'status' => $image->status->value,
                    'thumbnail' => $thumbnail,
                    'url' => $media?->getFullUrl(),
                    'alt_text' => $image->alt_text,
                    'caption' => $image->caption,
                ];
            });

        return Inertia::render('admin/photos/index', [
            'images' => $images,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/photos/upload');
    }

    public function edit(Image $image): Response
    {
        return Inertia::render('admin/photos/upload', [
            'image' => [
                'id' => $image->id,
                'title' => $image->title,
                'alt_text' => $image->alt_text,
                'caption' => $image->caption,
                'url' => $image->getFirstMedia('images')?->getFullUrl(),
            ],
        ]);
    }

    public function delete(Image $image): RedirectResponse
    {
        $image->delete();

        return to_route('admin.photos.index');
    }

    public function deleteSelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:images,id'],
        ]);

        Image::query()->whereIn('id', $validated['ids'])->delete();

        return to_route('admin.photos.index');
    }

    public function update(UpdateImageRequest $request, Image $image): RedirectResponse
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
            $image->update([
                'title' => $validated['title'],
                'alt_text' => $validated['alt_text'] ?? null,
                'caption' => $validated['caption'] ?? null,
            ]);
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

        return to_route('admin.photos.index');
    }
}
