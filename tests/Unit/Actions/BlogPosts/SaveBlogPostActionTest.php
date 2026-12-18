<?php

use App\Actions\BlogPosts\SaveBlogPostAction;
use App\Data\BlogPostData;
use App\Models\BlogPost;
use Illuminate\Validation\ValidationException;

it('reports a slug conflict at write time without changing the original content', function () {
    BlogPost::factory()->create(['slug' => 'taken']);
    $record = BlogPost::factory()->create(['slug' => 'original', 'body' => 'Original body']);
    $data = new BlogPostData('Changed', 'taken', 'Summary', 'Changed body', null);

    expect(fn () => app(SaveBlogPostAction::class)->handle($record, $data))
        ->toThrow(function (ValidationException $exception) {
            expect($exception->errors())->toBe(['slug' => ['The slug has already been taken.']]);
        });

    expect($record->refresh()->slug)->toBe('original')->and($record->body)->toBe('Original body');
});
