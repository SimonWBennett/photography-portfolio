<?php

namespace App\Enums;

/** Append only. Values are offsets from the least significant bit. */
enum PermissionArea: int
{
    case USERS = 0;
    case BLOG_POSTS = 2;
    case PHOTO_BOOKS = 4;
    case IMAGES = 6;
    case NAVIGATION = 8;
    case PAGES = 10;
    case SITE_CONFIGURATION = 12;
    case PERMISSIONS = 14;

    public function key(): string
    {
        return strtolower(str_replace('_', '-', $this->name));
    }

    /** @return array<string,self> */
    public static function active(): array
    {
        $areas = [];
        foreach (self::cases() as $area) {
            if (! in_array($area, [self::PAGES, self::SITE_CONFIGURATION], true)) {
                $areas[$area->key()] = $area;
            }
        }

        return $areas;
    }
}
