<?php

namespace App\Actions\Images;

use App\Enums\ImageStatus;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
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

    /**
     * @param  array<string, mixed>|null  $exifData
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
