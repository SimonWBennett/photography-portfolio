<?php

namespace App\Jobs;

use App\Enums\ImageStatus;
use App\Events\ImageStatusUpdated;
use App\Models\Image;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Throwable;

class PerformImageConversionsJob extends PerformConversionsJob
{
    public function handle(FileManipulator $fileManipulator): bool
    {
        $image = $this->media->model;

        if (! $image instanceof Image) {
            return parent::handle($fileManipulator);
        }

        $image->update(['status' => ImageStatus::PROCESSING]);
        ImageStatusUpdated::dispatch($image->slug, ImageStatus::PROCESSING);

        $result = parent::handle($fileManipulator);

        $this->media->refresh();

        foreach (['thumbnail', 'large', 'medium', 'small'] as $conversion) {
            if (! $this->media->hasGeneratedConversion($conversion)) {
                throw new \RuntimeException(
                    "Image conversion [{$conversion}] was not generated."
                );
            }
        }

        $image->update(['status' => ImageStatus::COMPLETE]);
        ImageStatusUpdated::dispatch($image->slug, ImageStatus::COMPLETE);

        return $result;
    }

    public function failed(Throwable $exception): void
    {
        $image = $this->media->model;

        if ($image instanceof Image) {
            $image->update(['status' => ImageStatus::FAILED]);
            ImageStatusUpdated::dispatch($image->slug, ImageStatus::FAILED);
        }
    }
}
