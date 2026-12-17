<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class PageData
{
    public function __construct(
        public string $title,
        public string $slug,
        public string $body,
        public ?CarbonImmutable $publishedAt,
    ) {}
}
