<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Models\PhotoBook;
use App\Support\CollectionLimits;
use App\Support\CollectionPagination;
use Inertia\Inertia;
use Inertia\Response;

class PhotoBookController extends Controller
{
    public function index(): Response
    {
        $query = PhotoBook::query()
            ->where('published', true)
            ->with('coverImage.media')
            ->withExists(['images as has_selected_cover' => fn ($query) => $query->whereColumn('images.id', 'photo_books.cover_image_id')])
            ->orderBy('title')
            ->orderBy('slug');
        $books = CollectionPagination::paginate($query, CollectionLimits::get('public_page_size', 24));

        return Inertia::render('photobooks/index', [
            'pagination' => CollectionPagination::metadata($books),
            'photoBooks' => $books->getCollection()->map(function (PhotoBook $book): array {
                $cover = $book->getAttribute('has_selected_cover') ? $book->coverImage : null;

                return [
                    'slug' => $book->slug,
                    'title' => $book->title,
                    'description' => $book->description,
                    'cover_url' => $cover?->variantUrl(['medium', 'large', 'small']),
                    'cover_srcset' => $cover?->sourceSet(),
                    'cover_alt' => $cover?->alt_text ?: $cover?->title,
                ];
            })->all(),
        ]);
    }

    public function show(PhotoBook $photoBook): Response
    {
        abort_unless($photoBook->published, 404);

        $query = $photoBook->images()->getQuery()
            ->select('images.*')
            ->whereHas('media', fn ($media) => $media->where('collection_name', 'images'))
            ->with('media');
        $cover = $photoBook->cover_image_id === null ? null : (clone $query)->whereKey($photoBook->cover_image_id)->first();
        if ($photoBook->cover_image_id !== null) {
            $query->where('images.id', '!=', $photoBook->cover_image_id);
        }

        $images = CollectionPagination::paginate(
            $query->orderBy('images.sort_order')->orderBy('images.id'),
            CollectionLimits::get('public_page_size', 24),
        );

        return Inertia::render('photobooks/show', [
            'title' => $photoBook->title,
            'description' => $photoBook->description,
            'cover' => $cover ? $this->photo($cover, isCover: true) : null,
            'images' => $images->getCollection()->map(fn (Image $image) => $this->photo($image))->filter()->values()->all(),
            'pagination' => CollectionPagination::metadata($images),
        ]);
    }

    /** @return array{slug: string, url: string, srcset: string|null, width: mixed, height: mixed, lightbox_url: string, alt: string, caption: string|null}|null */
    private function photo(Image $image, bool $isCover = false): ?array
    {
        $media = $image->getFirstMedia('images');
        if ($media === null) {
            return null;
        }

        $lightboxUrl = $image->variantUrl(['large', 'medium', 'small']) ?? asset('unavailable.svg');

        return [
            'slug' => $image->slug,
            'url' => $isCover ? $lightboxUrl : $image->variantUrl(['small', 'medium', 'large']) ?? $lightboxUrl,
            'srcset' => $image->sourceSet(),
            'width' => $media->getCustomProperty('width'),
            'height' => $media->getCustomProperty('height'),
            'lightbox_url' => $lightboxUrl,
            'alt' => $image->alt_text ?: $image->title,
            'caption' => $image->caption,
        ];
    }
}
