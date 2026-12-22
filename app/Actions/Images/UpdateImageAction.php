<?php

namespace App\Actions\Images;

use App\Models\Image;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class UpdateImageAction
{
    public function __construct(private ImageUploadAction $imageUpload) {}

    public function handle(
        Image $image,
        string $title,
        ?string $altText = null,
        ?string $caption = null,
        ?UploadedFile $uploadedFile = null,
        ?int $submittedBy = null,
    ): void {
        if ($uploadedFile !== null) {
            $this->imageUpload->stageImageFile($uploadedFile, $title, $altText, $caption, $image, $submittedBy);

            return;
        }

        try {
            $image->update([
                'title' => $title,
                'alt_text' => $altText,
                'caption' => $caption,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'An image already uses the slug generated from this title.',
            ]);
        }
    }
}
