<?php

namespace App\Actions\Images;

use App\Http\Resources\ImageEditResource;
use App\Http\Resources\ImageOptionResource;
use App\Http\Resources\ImageResource;
use App\Models\Image;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class GetImagesAction
{
    private const int PAGE_SIZE = 6;

    public function paginate(bool $selector = false, bool $requireMedia = false): AnonymousResourceCollection
    {
        $query = Image::query()->select(['id', 'slug', 'title', 'alt_text'])->orderBy('id');

        if ($requireMedia) {
            $query->whereHas('media', fn ($media) => $media->where('collection_name', 'images'));
        }

        if ($selector) {
            $search = request()->string('search')->trim()->limit(255, '')->toString();
            if ($search !== '') {
                $query->whereLike('title', '%'.$search.'%');
            }
        } else {
            $query->addSelect(['status', 'caption']);
        }

        $total = $query->count();
        $last = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = request()->query('page');
        $number = $page === 'last' ? $last : min($last, max(1, (int) filter_var($page, FILTER_VALIDATE_INT)));
        $images = $query->with('media')->paginate(self::PAGE_SIZE, page: $number, total: $total)->withQueryString();

        return $selector ? ImageOptionResource::collection($images) : ImageResource::collection($images);
    }

    /**
     * @return array{slug: string, title: string, alt_text: string|null, caption: string|null, url: string|null, original_url: string|null, exif: array<array-key, mixed>|null}
     */
    public function getImageForEdit(Image $image): array
    {
        $image->loadMissing('media');

        return ImageEditResource::make($image)->toArray(request());
    }
}
