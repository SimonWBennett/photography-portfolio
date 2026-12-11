<?php

namespace App\Data;

final readonly class PhotoBookImageSelection
{
    /** @param list<int> $imageIds */
    public function __construct(
        public array $imageIds,
        public ?int $coverImageId,
    ) {}
}
