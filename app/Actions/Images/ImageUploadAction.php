<?php

namespace App\Actions\Images;

use App\Enums\ImageStatus;
use App\Events\ImageStatusUpdated;
use App\Models\Image;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Throwable;

final class ImageUploadAction
{
    public function stageImageFile(
        UploadedFile $uploadedFile,
        string $title,
        ?string $altText = null,
        ?string $caption = null,
        ?Image $image = null,
    ): Image {
        $path = $uploadedFile->getPathname();
        $dimensions = $uploadedFile->isValid() && is_file($path) && is_readable($path) ? @getimagesize($path) : false;
        if (! $dimensions || $dimensions[2] !== IMAGETYPE_JPEG) {
            throw ValidationException::withMessages(['image' => 'Choose a readable JPEG image.']);
        }

        $committed = null;
        try {
            $attributes = [
                'title' => $title,
                'filename' => Str::ulid().'.jpg',
                'alt_text' => $altText,
                'caption' => $caption,
                'exif_data' => $this->extractExifData($path),
                'status' => ImageStatus::STAGED,
            ];

            return DB::transaction(function () use ($image, $attributes, $uploadedFile, $dimensions, &$committed) {
                $record = $image ? Image::query()->lockForUpdate()->findOrFail($image->id) : new Image;
                if (! $record->fill($attributes)->save()) {
                    throw new RuntimeException('Failed to save image.');
                }

                // A queue outage after commit must not prompt another upload of the same file.
                DB::afterCommit(function () use (&$committed, $record) {
                    $committed = $record;
                });

                // Bypass singleFile's immediate filesystem deletion until the replacement commits.
                if ($image) {
                    foreach ($record->media()->where('collection_name', 'images')->get() as $old) {
                        $record->media()->whereKey($old->getKey())->delete();
                        DB::afterCommit(fn () => rescue(fn () => app(Filesystem::class)->removeAllFiles($old)));
                    }
                }

                try {
                    $media = $record->addMedia($uploadedFile)
                        ->usingFileName($record->filename)
                        ->withCustomProperties(['width' => $dimensions[0], 'height' => $dimensions[1]])
                        ->toMediaCollection('images', 'public');
                } finally {
                    // FileAdder inserts the media row before copying the file or dispatching events.
                    $candidate = $media ?? $record->media()->where('file_name', $record->filename)->first();
                    if ($candidate) {
                        DB::afterRollBack(fn () => rescue(fn () => app(Filesystem::class)->removeAllFiles($candidate)));
                    }
                }

                return $record->unsetRelation('media');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'An image already uses the slug generated from this title.',
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            if ($committed instanceof Image) {
                $failed = Image::query()->whereKey($committed->id)
                    ->where('filename', $committed->filename)
                    ->where('status', ImageStatus::STAGED)
                    ->update(['status' => ImageStatus::FAILED]);

                $committed->refresh();
                if ($failed) {
                    rescue(fn () => ImageStatusUpdated::dispatch($committed->slug, ImageStatus::FAILED));
                }

                return $committed;
            }

            throw ValidationException::withMessages(['image' => 'Unable to save the image. Please try again.']);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractExifData(string $filePath): ?array
    {
        if (function_exists('exif_read_data') === false) {
            return null;
        }

        $mimeType = mime_content_type($filePath);

        if (in_array($mimeType, ['image/jpeg', 'image/jpg'], true) === false) {
            return null;
        }

        // Missing or malformed EXIF can emit warnings; metadata is optional.
        $exif = @exif_read_data($filePath, null, true, false);

        if ($exif === false) {
            return [];
        }

        $data = Arr::only(Arr::dot($exif), [
            'IFD0.Make',
            'IFD0.Model',
            'EXIF.UndefinedTag:0xA434',
            'EXIF.FNumber',
            'EXIF.FocalLength',
            'EXIF.ExposureTime',
            'EXIF.ISOSpeedRatings',
            'EXIF.DateTimeOriginal',
        ]);

        foreach ($data as $name => $value) {
            // Preserve binary metadata rather than dropping it or corrupting JSON.
            if (is_string($value) && (preg_match('//u', $value) !== 1
                || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1)) {
                $data[$name] = 'base64:'.base64_encode($value);
            }
        }

        return $data;
    }
}
