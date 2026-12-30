<?php

namespace App\Concerns;

use App\Models\Image;
use App\Support\MarkdownImageExtension;
use App\Support\MarkdownRenderer;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

trait ReferencesImages
{
    /** @return BelongsToMany<Image, $this> */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class);
    }

    protected static function bootReferencesImages(): void
    {
        static::saving(function (self $content): void {
            if ($content->isDirty('body') && str_contains($content->body, '/storage/')) {
                $references = new MarkdownImageExtension;
                app(MarkdownRenderer::class)->render($content->body, $references);
                $content->body = $references->replaceLegacyUrls($content->body);
            }
        });

        static::saved(function (self $content): void {
            if ($content->isDirty('body')) {
                $content->syncImageReferences();
            }
        });
    }

    public function syncImageReferences(): void
    {
        $references = new MarkdownImageExtension;
        app(MarkdownRenderer::class)->render($this->body, $references);
        $this->images()->sync(array_unique($references->imageIds));
    }

    public function saveEditorialContent(): bool
    {
        return DB::transaction(function (): bool {
            $check = $this->isDirty('body') && Gate::denies('images.read');
            $previous = [];
            if ($check && $this->exists) {
                static::query()->lockForUpdate()->findOrFail($this->getKey());
                $previous = $this->images()->allRelatedIds()->all();
            }

            if (! $this->save()) {
                return false;
            }

            if ($check && array_diff($this->images()->allRelatedIds()->all(), $previous)) {
                Gate::authorize('images.read');
            }

            return true;
        });
    }
}
