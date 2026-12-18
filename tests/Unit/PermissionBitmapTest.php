<?php

use App\Data\PermissionBitmap;
use App\Enums\AccessLevel;
use App\Enums\PermissionArea;

it('normalises complete bytes without truncating significant digits', function (string $input, string $expected) {
    expect(PermissionBitmap::fromHex($input)->hex())->toBe($expected);
})->with([['0', '00'], ['00', '00'], ['55', '55'], ['ff', 'FF'], ['3ff', '03FF'], ['FFFF', 'FFFF'], [str_repeat('0', 60).'c3ff', 'C3FF']]);

it('rejects malformed reserved and unallocated bits', function (string $hex) {
    expect(fn () => PermissionBitmap::fromHex($hex))->toThrow(InvalidArgumentException::class);
})->with(['', '0x03', ' 01', "FF\n", '-1', 'gg', '02', '08', '20', '80', '8000', '10000', '1'.str_repeat('0', 63), str_repeat('0', 65)]);

it('keeps each two-bit field independent and immutable', function (PermissionArea $area, string $read, string $full) {
    $none = PermissionBitmap::fromHex('00');
    $reader = $none->with($area, AccessLevel::READ);
    $manager = $reader->with($area, AccessLevel::FULL);
    expect($none->reads($area))->toBeFalse()->and($none->manages($area))->toBeFalse()
        ->and($reader->hex())->toBe($read)->and($reader->reads($area))->toBeTrue()->and($reader->manages($area))->toBeFalse()
        ->and($manager->hex())->toBe($full)->and(PermissionBitmap::fromHex($full)->reads($area))->toBeTrue()
        ->and($manager->manages($area))->toBeTrue()->and($manager->revoke($area)->equals($none))->toBeTrue()
        ->and($manager->exceeds($reader))->toBeTrue()->and($reader->exceeds($manager))->toBeFalse()
        ->and($reader->changes($manager))->toBe([$area]);
})->with([
    [PermissionArea::USERS, '01', '03'], [PermissionArea::BLOG_POSTS, '04', '0C'], [PermissionArea::PHOTO_BOOKS, '10', '30'], [PermissionArea::IMAGES, '40', 'C0'],
    [PermissionArea::NAVIGATION, '0100', '0300'], [PermissionArea::PAGES, '0400', '0C00'], [PermissionArea::SITE_CONFIGURATION, '1000', '3000'], [PermissionArea::PERMISSIONS, '4000', 'C000'],
]);

it('excludes inactive areas from delegation and effective access', function () {
    expect(PermissionBitmap::fromHex('3000')->any())->toBeFalse()
        ->and(PermissionBitmap::fromAssignments(['images' => 'read', 'navigation' => 'full'])->hex())->toBe('0340')
        ->and(PermissionBitmap::administrator()->hex())->toBe('CFFF')
        ->and(PermissionBitmap::fromHex('C3FF')->reads(PermissionArea::PAGES))->toBeFalse()
        ->and(fn () => PermissionBitmap::fromAssignments(['site-configuration' => 'read']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => PermissionBitmap::fromAssignments(['users' => 'admin']))->toThrow(InvalidArgumentException::class);
});

it('rejects non-string access levels instead of granting numeric permissions', function () {
    expect(fn () => PermissionBitmap::fromAssignments(['images' => 3]))
        ->toThrow(InvalidArgumentException::class, 'Invalid access level.');
});
