<?php

namespace App\Models;

use App\Enums\ImageStatus;
use App\Support\TitleSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable([
    'filename',
    'title',
    'alt_text',
    'caption',
    'exif_data',
    'status',
    'published',
    'featured',
    'sort_order',
])]
class Image extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;

    public const array CONVERSIONS = ['thumbnail' => 300, 'small' => 640, 'medium' => 1280, 'large' => 1920];

    /** @return Attribute<string, string> */
    protected function title(): Attribute
    {
        return Attribute::set(function (string $title): array {
            $slug = TitleSlug::from($title);
            if ($slug === '') {
                throw ValidationException::withMessages(['title' => 'Enter a title that can be used to generate a slug.']);
            }

            return ['title' => $title, 'slug' => $slug];
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'exif_data' => 'array',
            'status' => ImageStatus::class,
            'published' => 'boolean',
            'featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsToMany<PhotoBook, $this> */
    public function photoBooks(): BelongsToMany
    {
        return $this->belongsToMany(PhotoBook::class);
    }

    /** @return BelongsToMany<BlogPost, $this> */
    public function blogPosts(): BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class);
    }

    /** @return BelongsToMany<Page, $this> */
    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class);
    }

    /** @return HasMany<PhotoBook, $this> */
    public function coveredPhotoBooks(): HasMany
    {
        return $this->hasMany(PhotoBook::class, 'cover_image_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->useDisk('photographs')
            ->acceptsMimeTypes([
                'image/jpeg',
                'image/jpg',
            ])
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::CONVERSIONS as $name => $width) {
            $conversion = $this->addMediaConversion($name)->queued();
            $conversion->format('webp');
            if ($name === 'thumbnail') {
                $conversion->fit(Fit::Crop, $width, $width);
            } else {
                $conversion->width($width);
            }
        }
    }

    public function thumbnailUrl(): ?string
    {
        return $this->variantUrl(array_keys(self::CONVERSIONS), true);
    }

    public function previewUrl(): ?string
    {
        return $this->variantUrl(['medium', 'large', 'small'], true);
    }

    /** @param list<string> $preferences */
    public function variantUrl(array $preferences, bool $admin = false): ?string
    {
        $media = $this->getFirstMedia('images');
        foreach ($preferences as $name) {
            if ($media?->hasGeneratedConversion($name)) {
                return $admin ? $media->getUrl($name) : route('photographs.show', [$this->id, $name]);
            }
        }

        return null;
    }

    public function sourceSet(): ?string
    {
        $media = $this->getFirstMedia('images');
        if (! $media) {
            return null;
        }

        $sources = [];
        foreach (self::CONVERSIONS as $name => $width) {
            if ($name !== 'thumbnail' && $media->hasGeneratedConversion($name)) {
                $sources[] = route('photographs.show', [$this->id, $name]).' '.$width.'w';
            }
        }

        return $sources ? implode(', ', $sources) : null;
    }
}
