<?php

namespace App\Jobs;

use App\Enums\ImageStatus;
use App\Events\ImageStatusUpdated;
use App\Models\Image;
use App\Support\PhotographFiles;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Throwable;

class PerformImageConversionsJob extends PerformConversionsJob
{
    public function handle(FileManipulator $fileManipulator): bool
    {
        if ($this->media->model_type !== (new Image)->getMorphClass()) {
            return parent::handle($fileManipulator);
        }

        $image = $this->media->model;
        if (! $image instanceof Image || $this->media->disk !== 'photographs' || $this->media->conversions_disk !== 'photographs') {
            return false;
        }

        if (! $this->transition($image, ImageStatus::PROCESSING)) {
            return false;
        }

        $result = parent::handle($fileManipulator);

        $fresh = $this->media->fresh();
        if (! $fresh) {
            return false;
        }

        foreach (array_keys(Image::CONVERSIONS) as $conversion) {
            if (! $fresh->hasGeneratedConversion($conversion) || ! PhotographFiles::isCleanWebp($fresh->getPath($conversion))) {
                throw new \RuntimeException(
                    "Image conversion [{$conversion}] was not generated."
                );
            }
        }

        $this->transition($image, ImageStatus::COMPLETE);

        return $result;
    }

    public function failed(Throwable $exception): void
    {
        $image = $this->media->model;

        if ($image instanceof Image) {
            $this->transition($image, ImageStatus::FAILED);
        }
    }

    private function transition(Image $image, ImageStatus $status): bool
    {
        $updated = Image::query()->whereKey($image->id)
            ->whereHas('media', fn ($query) => $query->whereKey($this->media->getKey()))
            ->update(['status' => $status]);

        if ($updated) {
            ImageStatusUpdated::dispatch($image->slug, $status);
        }

        return (bool) $updated;
    }
}
