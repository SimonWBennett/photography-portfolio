<?php

namespace App\Actions\Images;

use App\Http\Resources\ImageEditResource;
use App\Http\Resources\ImageOptionResource;
use App\Http\Resources\ImageResource;
use App\Models\Image;
use App\Support\CollectionPagination;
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

        $images = CollectionPagination::paginate($query->with('media'), self::PAGE_SIZE);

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
