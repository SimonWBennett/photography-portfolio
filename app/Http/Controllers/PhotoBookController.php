<?php

namespace App\Http\Controllers;

use App\Models\PhotoBook;
use Inertia\Inertia;
use Inertia\Response;

class PhotoBookController extends Controller
{
    public function show(PhotoBook $photoBook): Response
    {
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
            $conversion = $isCover ? 'large' : 'medium';
            $photo = [
                'slug' => $image->slug,
                'url' => $media->hasGeneratedConversion($conversion) ? $media->getFullUrl($conversion) : $media->getFullUrl(),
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
