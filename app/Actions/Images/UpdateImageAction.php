<?php

namespace App\Actions\Images;

use App\Models\Image;
use Illuminate\Http\UploadedFile;

final class UpdateImageAction
{
    public function __construct(private ImageUploadAction $imageUpload) {}

    public function handle(
        Image $image,
        string $title,
        ?string $altText = null,
        ?string $caption = null,
        ?UploadedFile $uploadedFile = null,
    ): void {
        if ($uploadedFile !== null) {
            $this->imageUpload->stageImageFile($uploadedFile, $title, $altText, $caption, $image);

            return;
        }

        $image->update([
            'title' => $title,
            'alt_text' => $altText,
            'caption' => $caption,
        ]);
    }
}
