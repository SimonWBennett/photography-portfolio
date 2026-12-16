<?php

namespace App\Enums;

enum AccessLevel: int
{
    case NONE = 0;
    case READ = 1;
    case FULL = 3;

    public function key(): string
    {
        return strtolower($this->name);
    }

    public static function named(string $name): self
    {
        foreach (self::cases() as $level) {
            if ($name === $level->key()) {
                return $level;
            }
        }
        throw new \InvalidArgumentException('Invalid access level.');
    }
}
