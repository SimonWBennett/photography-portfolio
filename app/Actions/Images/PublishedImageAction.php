<?php

namespace App\Actions\Images;

use App\Models\Image;
use App\Support\PageSlugs;

final class PublishedImageAction
{
    public function __construct(private readonly PageSlugs $slugs) {}

    public function handle(Image $image): bool
    {
        if ($image->photoBooks()->where('photo_books.published', true)->exists()
            || $image->blogPosts()->where('published_at', '<=', now())->exists()) {
            return true;
        }

        foreach ($image->pages()->published()->select('pages.slug')->toBase()->cursor() as $page) {
            if (! $this->slugs->reserved($page->slug)) {
                return true;
            }
        }

        return false;
    }
}
