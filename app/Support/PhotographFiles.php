<?php

namespace App\Support;

final class PhotographFiles
{
    /** @return array{width:int,height:int}|null */
    public static function jpegDimensions(string $path): ?array
    {
        $dimensions = @getimagesize($path);
        if (! $dimensions || $dimensions[2] !== IMAGETYPE_JPEG) {
            return null;
        }

        $exif = function_exists('exif_read_data') ? @exif_read_data($path, 'IFD0') : false;
        $orientation = $exif ? ($exif['Orientation'] ?? 1) : 1;

        return in_array($orientation, [5, 6, 7, 8], true)
            ? ['width' => $dimensions[1], 'height' => $dimensions[0]]
            : ['width' => $dimensions[0], 'height' => $dimensions[1]];
    }

    /** Only simple, single-frame WebP. Extended containers can carry EXIF, XMP and profiles. */
    public static function isCleanWebp(string $path): bool
    {
        clearstatcache(true, $path);
        if (! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $header = file_get_contents($path, false, null, 0, 20);
        if (! $header || strlen($header) !== 20 || substr($header, 0, 4) !== 'RIFF'
            || ! in_array(substr($header, 8, 8), ['WEBPVP8 ', 'WEBPVP8L'], true)) {
            return false;
        }

        $size = filesize($path);
        $lengths = unpack('x4/Vriff/x8/Vchunk', $header);
        if (! $lengths) {
            return false;
        }
        $chunk = $lengths['chunk'];

        return $size === $lengths['riff'] + 8
            && 20 + $chunk + ($chunk % 2) === $size
            && @exif_imagetype($path) === IMAGETYPE_WEBP;
    }
}
