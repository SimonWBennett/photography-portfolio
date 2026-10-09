<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Images\ImageUploadAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreImageRequest;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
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
