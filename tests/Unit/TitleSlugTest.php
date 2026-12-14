<?php

use App\Support\TitleSlug;

it('normalises titles and bounds the generated URL segment', function (string $title, string $expected) {
    expect(TitleSlug::from($title))->toBe($expected);
})->with([
    ['  Café & Zürich @  Night!  ', 'cafe-and-zurich-at-night'],
    ['!!!', ''],
    [str_repeat('a', 255), str_repeat('a', 255)],
    [str_repeat('a', 254).'&', str_repeat('a', 254)],
    ['  Two ... words  ', 'two-words'],
]);
