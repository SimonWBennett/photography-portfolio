<?php

use App\Actions\Images\UpdateImageAction;
use App\Models\Image;
use Illuminate\Validation\ValidationException;

it('preserves metadata when a renamed image collides with another slug', function () {
    Image::create(['title' => 'Taken', 'filename' => 'taken.jpg']);
    $image = Image::create(['title' => 'Original', 'filename' => 'old.jpg', 'caption' => 'Keep']);

    expect(fn () => app(UpdateImageAction::class)->handle($image, 'Taken!', caption: 'Changed'))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toBe(['slug' => ['An image already uses the slug generated from this title.']]);
        });

    expect($image->refresh()->slug)->toBe('original')->and($image->caption)->toBe('Keep');
});
