<?php

namespace App\Support;

use App\Models\Image;
use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

final class PhotographUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        if ($this->media->model_type !== (new Image)->getMorphClass()) {
            return parent::getUrl();
        }

        return route('admin.photographs.show', [$this->media->model_id, $this->conversion?->getName() ?? 'original'], false);
    }
}
