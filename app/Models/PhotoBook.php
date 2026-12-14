<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title',
    'slug',
    'description',
    'published',
    'cover_image_id',
])]
class PhotoBook extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'cover_image_id' => 'integer',
            'published' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Image, $this> */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class);
    }

    /** @return BelongsTo<Image, $this> */
    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(Image::class);
    }
}
