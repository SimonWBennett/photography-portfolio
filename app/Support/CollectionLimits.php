<?php

namespace App\Support;

final class CollectionLimits
{
    public static function get(string $key, int $default): int
    {
        $value = config("collection-limits.$key");

        return is_int($value) && $value >= 1 && $value <= 1000 ? $value : $default;
    }
}
