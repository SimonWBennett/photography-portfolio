<?php

namespace App\Data;

use App\Enums\AccessLevel;
use App\Enums\PermissionArea;
use InvalidArgumentException;

final readonly class PermissionBitmap
{
    /** @param array<int,AccessLevel> $levels */
    private function __construct(private array $levels) {}

    public static function fromHex(string $hex): self
    {
        if (! preg_match('/\A[a-fA-F0-9]{1,64}\z/', $hex)) {
            throw new InvalidArgumentException('Invalid permission bitmap.');
        }
        $levels = [];
        foreach (str_split(strrev($hex)) as $index => $digit) {
            foreach ([0, 2] as $shift) {
                $offset = $index * 4 + $shift;
                $bits = (hexdec($digit) >> $shift) & 3;
                if ($bits === 0) {
                    continue;
                }
                if (! PermissionArea::tryFrom($offset)) {
                    throw new InvalidArgumentException('Unknown permission bits.');
                }
                $levels[$offset] = AccessLevel::tryFrom($bits) ?? throw new InvalidArgumentException('Reserved access level.');
            }
        }

        return new self($levels);
    }

    public function hex(): string
    {
        $digits = array_fill(0, 64, 0);
        foreach ($this->levels as $offset => $level) {
            $digits[intdiv($offset, 4)] |= $level->value << ($offset % 4);
        }
        $hex = ltrim(strtoupper(implode('', array_map(dechex(...), array_reverse($digits)))), '0');

        return $hex === '' ? '00' : (strlen($hex) % 2 ? '0'.$hex : $hex);
    }

    /** @param array<string,mixed> $assignments */
    public static function fromAssignments(array $assignments): self
    {
        $bitmap = new self([]);
        $areas = PermissionArea::active();
        foreach ($assignments as $key => $name) {
            $area = $areas[$key] ?? throw new InvalidArgumentException('Unsupported permission area.');
            if (! is_string($name)) {
                throw new InvalidArgumentException('Invalid access level.');
            }
            $bitmap = $bitmap->with($area, AccessLevel::named($name));
        }

        return $bitmap;
    }

    public static function administrator(): self
    {
        return self::fromAssignments(array_fill_keys(array_keys(PermissionArea::active()), 'full'));
    }

    public function level(PermissionArea $area): AccessLevel
    {
        return $this->levels[$area->value] ?? AccessLevel::NONE;
    }

    public function reads(PermissionArea $area): bool
    {
        return $this->level($area) !== AccessLevel::NONE;
    }

    public function manages(PermissionArea $area): bool
    {
        return $this->level($area) === AccessLevel::FULL;
    }

    public function with(PermissionArea $area, AccessLevel $level): self
    {
        $levels = $this->levels;
        $levels[$area->value] = $level;

        return new self($levels);
    }

    public function revoke(PermissionArea $area): self
    {
        return $this->with($area, AccessLevel::NONE);
    }

    public function any(): bool
    {
        return array_any(PermissionArea::active(), $this->reads(...));
    }

    /** @return array<string,string> */
    public function assignments(): array
    {
        return array_map(fn (PermissionArea $area): string => $this->level($area)->key(), PermissionArea::active());
    }

    public function exceeds(self $scope): bool
    {
        return array_any(PermissionArea::cases(), fn (PermissionArea $area): bool => $this->level($area)->value > $scope->level($area)->value);
    }

    /** @return list<PermissionArea> */
    public function changes(self $other): array
    {
        return array_values(array_filter(PermissionArea::cases(), fn (PermissionArea $area): bool => $this->level($area) !== $other->level($area)));
    }

    public function equals(self $other): bool
    {
        return $this->changes($other) === [];
    }
}
