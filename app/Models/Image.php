<?php

namespace App\Models;

use App\Enums\ImageStatus;
use App\Support\TitleSlug;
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

class Image extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;

    protected $fillable = [
        'filename',
        'title',
        'alt_text',
        'caption',
        'exif_data',
        'status',
        'published',
        'featured',
        'sort_order',
    ];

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

    /** @return HasMany<PhotoBook, $this> */
    public function coveredPhotoBooks(): HasMany
    {
        return $this->hasMany(PhotoBook::class, 'cover_image_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->acceptsMimeTypes([
                'image/jpeg',
                'image/jpg',
            ])
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumbnail')
            ->format('webp')
            ->fit(Fit::Crop, 300, 300);

        $this->addMediaConversion('large')
            ->format('webp')
            ->width(1920);

        $this->addMediaConversion('medium')
            ->format('webp')
            ->width(1280);

        $this->addMediaConversion('small')
            ->format('webp')
            ->width(640);
    }
}
