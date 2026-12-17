<?php

namespace App\Actions\Pages;

use App\Models\Page;
use App\Support\PageSlugs;

final class GetPublishedPageAction
{
    public function __construct(private readonly PageSlugs $slugs) {}

    public function handle(string $slug): Page
    {
        abort_if($this->slugs->reserved($slug), 404);

        return Page::query()->published()->where('slug', $slug)->firstOrFail();
    }
}
