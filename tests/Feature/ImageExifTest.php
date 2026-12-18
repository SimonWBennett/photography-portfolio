<?php

use App\Actions\Images\ImageUploadAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('accepts an image without camera metadata even when EXIF support is unavailable', function () {
    Storage::fake('photographs');
    Queue::fake();

    $image = app(ImageUploadAction::class)->stageImageFile(UploadedFile::fake()->image('plain.jpg'), 'Plain');

    expect($image->fresh()->exif_data)->toBe(function_exists('exif_read_data') ? [] : null);
    Storage::disk('photographs')->assertExists($image->getFirstMedia('images')->getPathRelativeToRoot());
});

it('persists only the selected photo information tags', function () {
    if (! function_exists('exif_read_data')) {
        $this->markTestSkipped('The EXIF extension is required.');
    }

    Storage::fake('local');
    Storage::fake('photographs');
    Queue::fake();

    $file = UploadedFile::fake()->image('metadata.jpg');
    $jpeg = file_get_contents($file->getPathname());

    // A little-endian TIFF directory embedded in a JPEG APP1 segment.
    $tags = [
        [0x0102, 3, 3, pack('v3', 8, 8, 8)],
        [0x010E, 2, 8, "Photo \xFF\0"],
        [0x010F, 2, 7, "Camera\0"],
        [0x0110, 2, 6, "Lens\x01\0"],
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
    $metadata = $result->fresh()->exif_data;

    expect($metadata)->toBe(['IFD0.Make' => 'Camera', 'IFD0.Model' => 'base64:TGVucwE=']);
});

it('rotates pixels before stripping EXIF, GPS, serial, thumbnail, IPTC and XMP from every WebP', function () {
    Storage::fake('photographs');
    config(['media-library.queue_connection_name' => 'sync']);
    $jpeg = file_get_contents(($source = UploadedFile::fake()->image('portrait.jpg', 240, 120))->getPathname());
    $thumbnail = file_get_contents(($tiny = UploadedFile::fake()->image('thumb.jpg', 8, 4))->getPathname());

    // TIFF offsets from the II marker. The directories start at 8, 62, 80 and 110.
    $exif = "Exif\0\0II".pack('vVv', 42, 8, 4)
        .pack('vvVV', 0x010F, 2, 7, 152)
        .pack('vvVV', 0x0112, 3, 1, 6)
        .pack('vvVV', 0x8769, 4, 1, 62)
        .pack('vvVV', 0x8825, 4, 1, 80)
        .pack('Vv', 110, 1)
        .pack('vvVV', 0xA431, 2, 10, 159)
        .pack('Vv', 0, 2)
        .pack('vvVV', 1, 2, 2, ord('N'))
        .pack('vvVV', 2, 5, 3, 169)
        .pack('Vv', 0, 3)
        .pack('vvVV', 0x0103, 3, 1, 6)
        .pack('vvVV', 0x0201, 4, 1, 193)
        .pack('vvVV', 0x0202, 4, 1, strlen($thumbnail))
        .pack('V', 0)."Camera\0Secret123\0".pack('V6', 51, 1, 27, 1, 9, 1).$thumbnail;
    $xmp = "http://ns.adobe.com/xap/1.0/\0<x:xmpmeta>Private history</x:xmpmeta>";
    $iptc = "Photoshop 3.0\0Private author";
    $bytes = substr($jpeg, 0, 2)
        ."\xFF\xE1".pack('n', strlen($exif) + 2).$exif
        ."\xFF\xE1".pack('n', strlen($xmp) + 2).$xmp
        ."\xFF\xED".pack('n', strlen($iptc) + 2).$iptc.substr($jpeg, 2);
    $upload = UploadedFile::fake()->createWithContent('portrait.jpg', $bytes);
    $image = app(ImageUploadAction::class)->stageImageFile($upload, 'Portrait')->fresh();
    $media = $image->getFirstMedia('images');
    expect(file_get_contents($media->getPath()))->toBe($bytes)
        ->and(exif_read_data($media->getPath())['GPSLatitude'])->toBe(['51/1', '27/1', '9/1'])
        ->and(exif_thumbnail($media->getPath()))->toBe($thumbnail)
        ->and($image->exif_data['IFD0.Make'])->toBe('Camera')
        ->and($media->getCustomProperty('width'))->toBe(120);

    foreach ($image::CONVERSIONS as $variant => $width) {
        $path = $media->getPath($variant);
        $webp = file_get_contents($path);
        expect(substr($webp, 8, 8))->toBe('WEBPVP8 ')
            ->and($webp)->not->toContain('EXIF', 'Secret123', 'XMP ', 'Private history', 'Private author', $thumbnail)
            ->and(getimagesize($path)[1])->toBe($variant === 'thumbnail' ? $width : 2 * $width);
    }
});
