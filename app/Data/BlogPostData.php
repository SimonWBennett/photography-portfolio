<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class BlogPostData
{
    public function __construct(
        public string $title,
        public string $slug,
        public string $summary,
        public string $body,
        public ?CarbonImmutable $publishedAt,
    ) {}
}
