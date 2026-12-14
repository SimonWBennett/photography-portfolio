<?php

namespace App\Support;

use Illuminate\Support\Str;

final class TitleSlug
{
    public static function from(string $title): string
    {
        $slug = Str::slug($title, dictionary: ['@' => 'at', '&' => 'and']);

        return rtrim(Str::substr($slug, 0, 255), '-');
    }
}
