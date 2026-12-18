<?php

use App\Actions\Pages\SavePageAction;
use App\Data\PageData;
use App\Models\Page;
use Illuminate\Validation\ValidationException;

it('reports a slug conflict at write time without changing the original content', function () {
    Page::factory()->create(['slug' => 'taken']);
    $record = Page::factory()->create(['slug' => 'original', 'body' => 'Original body']);
    $data = new PageData('Changed', 'taken', 'Changed body', null);

    expect(fn () => app(SavePageAction::class)->handle($record, $data))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toBe(['slug' => ['The slug has already been taken.']]);
        });

    expect($record->refresh()->slug)->toBe('original')->and($record->body)->toBe('Original body');
});
