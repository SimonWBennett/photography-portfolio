<?php

use App\Models\Image;
use App\Models\PhotoBook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('returns 404 for unsafe WebP data even when the reported container size matches', function (string $change) {
    $disk = Storage::fake('photographs');
    Queue::fake();
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $media = $image->addMedia(UploadedFile::fake()->image('lake.jpg'))->toMediaCollection('images', 'photographs');
    $book = PhotoBook::create(['title' => 'Lakes', 'slug' => 'lakes', 'description' => 'Views', 'published' => true]);
    $book->images()->attach($image);
    $path = $media->getPathRelativeToRoot('small');
    $disk->makeDirectory(dirname($path));
    imagewebp(imagecreatetruecolor(12, 12), $disk->path($path));
    $media->markAsConversionGenerated('small');
    $url = route('photographs.show', [$image->id, 'small']);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');

    $bytes = $disk->get($path);
    $changed = match ($change) {
        'extra metadata chunk' => $bytes.'EXIF'.pack('V', 4).'data',
        'truncated image chunk' => substr($bytes, 0, -4),
        'extended container' => substr_replace($bytes, 'VP8X', 12, 4),
    };
    $disk->put($path, substr_replace($changed, pack('V', strlen($changed) - 8), 4, 4));

    $this->get($url)->assertNotFound();
    $this->actingAsAdmin()->get($media->getUrl('small'))->assertNotFound();
    $disk->assertExists($media->getPathRelativeToRoot());
})->with(['extra metadata chunk', 'truncated image chunk', 'extended container']);
