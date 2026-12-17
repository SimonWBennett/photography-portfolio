<?php

namespace App\Http\Controllers;

use App\Actions\Images\PublishedImageAction;
use App\Models\Image;
use App\Support\PhotographFiles;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PhotographController extends Controller
{
    public function show(Image $image, string $variant, PublishedImageAction $published): BinaryFileResponse
    {
        abort_unless(isset(Image::CONVERSIONS[$variant]) && $published->handle($image), 404);

        return $this->file($image, $variant);
    }

    public function preview(Image $image, string $variant): BinaryFileResponse
    {
        return $this->file($image, $variant);
    }

    private function file(Image $image, string $variant): BinaryFileResponse
    {
        $image->loadMissing('media');
        $media = $image->getFirstMedia('images');
        abort_unless($media && $media->disk === 'photographs' && $media->conversions_disk === 'photographs', 404);

        if ($variant === 'original') {
            $path = $media->getPath();
            abort_unless(is_file($path), 404);
        } else {
            abort_unless($media->hasGeneratedConversion($variant), 404);
            $path = $media->getPath($variant);
            abort_unless(PhotographFiles::isCleanWebp($path), 404);
        }

        $response = response()->file($path, [
            'Content-Type' => $variant === 'original' ? 'image/jpeg' : 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
