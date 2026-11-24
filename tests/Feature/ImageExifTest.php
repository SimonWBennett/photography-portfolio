<?php

use App\Actions\Images\ImageUploadAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('persists only the selected photo information tags', function () {
    if (! function_exists('exif_read_data')) {
        $this->markTestSkipped('The EXIF extension is required.');
    }

    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $file = UploadedFile::fake()->image('metadata.jpg');
    $jpeg = file_get_contents($file->getPathname());

    // A little-endian TIFF directory embedded in a JPEG APP1 segment.
    $tags = [
        [0x0102, 3, 3, pack('v3', 8, 8, 8)],
        [0x010E, 2, 8, "Photo \xFF\0"],
        [0x010F, 2, 7, "Camera\0"],
        [0x8298, 2, 12, 'My copyright'],
    ];
    $offset = 8 + 2 + count($tags) * 12 + 4;
    $entries = '';
    $values = '';

    foreach ($tags as [$tag, $type, $count, $value]) {
        $entries .= pack('vvVV', $tag, $type, $count, $offset);
        $values .= $value;
        $offset += strlen($value);
    }

    $exif = "Exif\0\0II".pack('vV', 42, 8)
        .pack('v', count($tags)).$entries.pack('V', 0).$values;
    file_put_contents($file->getPathname(), substr($jpeg, 0, 2)
        ."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

    $result = app(ImageUploadAction::class)->stageImageFile($file, 'Metadata photo');
    $metadata = $result['image']->fresh()->exif_data;

    expect($metadata)->toBe(['IFD0.Make' => 'Camera']);
});
