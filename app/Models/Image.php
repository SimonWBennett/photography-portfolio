<?php

namespace App\Models;

use App\Enums\ImageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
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
