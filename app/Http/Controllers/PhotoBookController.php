<?php

namespace App\Http\Controllers;

use App\Models\PhotoBook;
use Inertia\Inertia;
use Inertia\Response;

class PhotoBookController extends Controller
{
    public function index(): Response
    {
        $books = PhotoBook::query()
            ->where('published', true)
            ->with('coverImage.media')
            ->withExists(['images as has_selected_cover' => fn ($query) => $query->whereColumn('images.id', 'photo_books.cover_image_id')])
            ->orderBy('title')
            ->orderBy('slug')
            ->get();

        return Inertia::render('photobooks/index', [
            'photoBooks' => $books->map(function (PhotoBook $book): array {
                $cover = $book->getAttribute('has_selected_cover') ? $book->coverImage : null;

                return [
                    'slug' => $book->slug,
                    'title' => $book->title,
                    'description' => $book->description,
                    'cover_url' => $cover?->previewUrl(),
                    'cover_srcset' => $cover?->sourceSet(),
                    'cover_alt' => $cover?->alt_text ?: $cover?->title,
                ];
            })->all(),
        ]);
    }

    public function show(PhotoBook $photoBook): Response
    {
        abort_unless($photoBook->published, 404);

        $cover = null;
        $images = [];

        foreach ($photoBook->images()
            ->with('media')
            ->orderBy('images.sort_order')
            ->orderBy('images.id')
            ->get() as $image) {
            $media = $image->getFirstMedia('images');
            if ($media === null) {
                continue;
            }

            $isCover = $image->id === $photoBook->cover_image_id;

            $lightboxUrl = $media->getAvailableFullUrl(['large', 'medium', 'small']);
            $photo = [
                'slug' => $image->slug,
                'url' => $isCover ? $lightboxUrl : $media->getAvailableFullUrl(['small', 'medium', 'large']),
                'srcset' => $image->sourceSet(),
                'width' => $media->getCustomProperty('width'),
                'height' => $media->getCustomProperty('height'),
                'lightbox_url' => $lightboxUrl,
                'original_url' => $media->getFullUrl(),
                'alt' => $image->alt_text ?: $image->title,
                'caption' => $image->caption,
            ];

            if ($isCover) {
                $cover = $photo;
            } else {
                $images[] = $photo;
            }
        }

        return Inertia::render('photobooks/show', [
            'title' => $photoBook->title,
            'description' => $photoBook->description,
            'cover' => $cover,
            'images' => $images,
        ]);
    }
}
