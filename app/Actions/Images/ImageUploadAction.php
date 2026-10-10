<?php

namespace App\Actions\Images;

use App\Enums\ImageStatus;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class ImageUploadAction
{
    public function __construct(
        protected UploadedFile $imageFile,
        protected string $title,
        protected ?string $altText = null,
        protected ?string $caption = null
    ) {}

    public static function for(
        UploadedFile $uploadedFile,
        string $title,
        ?string $altText = null,
        ?string $caption = null
    ): ImageUploadAction {
        return new ImageUploadAction(
            imageFile: $uploadedFile,
            title: $title,
            altText: $altText,
            caption: $caption,
        );
    }

    /**
     * @return array{stagedPath: string, image: Image}
     *
     * @throws RuntimeException
     */
    public function stageImageFile(?Image $image = null): array
    {
        if ($this->imageFile->isValid() === false) {
            throw new RuntimeException('Invalid image file');
        }

        if ($this->imageFile->extension() === null) {
            throw new RuntimeException('Invalid image file');
        }

        $imagePath = $this->imageFile->store('staging/images', ['disk' => 'local']);

        if ($imagePath === false) {
            throw new RuntimeException('Failed to stage image file');
        }

        $absolutePath = Storage::disk('local')->path($imagePath);

        if (is_file($absolutePath) === false || is_readable($absolutePath) === false) {
            throw new RuntimeException('The original image is not readable.');
        }

        // extract image exif data
        $exifData = $this->extractExifData($absolutePath);

        if ($image) {
            $image->update([
                'filename' => sprintf('%s.%s', Str::ulid(), $this->imageFile->extension()),
                'title' => $this->title,
                'alt_text' => $this->altText,
                'caption' => $this->caption,
                'exif_data' => $exifData,
                'status' => ImageStatus::STAGED,
            ]);
        } else {
            $image = $this->createDatabaseRecord($this->imageFile, $exifData);
        }

        $image->addMedia($absolutePath)
            ->usingFileName($image->filename)
            ->toMediaCollection('images', 'public');

        return [
            'stagedPath' => $imagePath,
            'image' => $image,
        ];
    }

    /**
     * @return array<string, int|float|string>|null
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

        $fields = [
            'camera_make' => ['IFD0', 'Make'],
            'camera_model' => ['IFD0', 'Model'],
            'lens_model' => ['EXIF', 'LensModel'],
            'exposure_time' => ['EXIF', 'ExposureTime'],
            'f_number' => ['EXIF', 'FNumber'],
            'iso' => ['EXIF', 'ISOSpeedRatings'],
            'focal_length' => ['EXIF', 'FocalLength'],
            'taken_at' => ['EXIF', 'DateTimeOriginal'],
            'orientation' => ['IFD0', 'Orientation'],
        ];

        $data = [];

        foreach ($fields as $name => [$section, $tag]) {
            $value = $exif[$section][$tag] ?? null;

            if (is_string($value)) {
                $value = trim($value);

                // Only retain strings that can be safely encoded as JSON.
                if ($value === '' || preg_match('//u', $value) !== 1) {
                    continue;
                }
            }

            if (is_string($value) || is_int($value) || is_float($value)) {
                $data[$name] = $value;
            }
        }

        return $data;
    }

    /**
     * @param  array<string, int|float|string>|null  $exifData
     */
    private function createDatabaseRecord(
        UploadedFile $imageFile,
        ?array $exifData = null
    ): Image {
        return Image::create([
            'filename' => sprintf('%s.%s', Str::ulid(), $imageFile->extension()),
            'title' => $this->title,
            'alt_text' => $this->altText ?? null,
            'caption' => $this->caption ?? null,
            'exif_data' => $exifData,
        ]);
    }
}
