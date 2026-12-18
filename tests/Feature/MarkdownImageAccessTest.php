<?php

use App\Actions\Images\PublishedImageAction;
use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use App\Models\User;

it('does not publish a private photo through lookalike URLs or Markdown examples', function (string $markup) {
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $post = BlogPost::factory()->create([
        'body' => sprintf($markup, $image->id),
        'published_at' => now(),
    ]);

    expect($post->images()->count())->toBe(0)
        ->and(app(PublishedImageAction::class)->handle($image))->toBeFalse();
})->with([
    'other origin' => '![Lake](https://external.example.org/photographs/%d/small)',
    'unknown conversion' => '![Lake](/photographs/%d/unknown)',
    'original file' => '![Lake](/admin/photographs/%d/original)',
    'inline code sample' => '`![Lake](/photographs/%d/small)`',
    'unused definition' => "Field notes\n\n[lake]: /photographs/%d/small",
]);

it('keeps duplicate uses of an existing photo but rolls back a same-size swap by a restricted editor', function () {
    $existing = Image::create(['title' => 'Existing', 'filename' => 'existing.jpg']);
    $private = Image::create(['title' => 'Private', 'filename' => 'private.jpg']);
    $page = Page::factory()->create([
        'published_at' => now(),
        'body' => "![Lake](/photographs/{$existing->id}/small)",
    ]);
    $editor = User::factory()->withTwoFactor()->create(['permissions' => '0C00']);
    $this->actingAs($editor)->withSession(['auth.two_factor_user' => $editor->id]);
    $url = route('admin.pages.update', $page);
    $body = "![Lake][view]\n\n![Detail][view]\n\n[view]: /admin/photographs/{$existing->id}/medium";

    $this->putJson($url, ['title' => 'Retained', 'body' => $body])->assertOk();
    expect($page->images()->sole()->id)->toBe($existing->id);

    $this->putJson($url, [
        'title' => 'Swapped',
        'body' => "![Lake](/photographs/{$private->id}/small)",
    ])->assertForbidden();

    $published = app(PublishedImageAction::class);
    expect($page->refresh()->body)->toBe($body)->and($page->title)->toBe('Retained')
        ->and($page->images()->sole()->id)->toBe($existing->id)
        ->and($published->handle($existing))->toBeTrue()
        ->and($published->handle($private))->toBeFalse();

    $this->putJson($url, ['title' => 'Removed', 'body' => 'No photos'])->assertOk();
    expect($published->handle($existing))->toBeFalse();
});

it('checks all published page references when a reserved slug precedes a reachable page', function () {
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $attributes = ['published_at' => now(), 'body' => "![Lake](/photographs/{$image->id}/small)"];
    Page::factory()->create(['slug' => 'admin', ...$attributes]);
    $page = Page::factory()->create(['slug' => 'lake', ...$attributes]);
    $published = app(PublishedImageAction::class);

    expect($published->handle($image))->toBeTrue();
    $page->delete();
    expect($published->handle($image))->toBeFalse();
    $page->restore();
    expect($published->handle($image))->toBeTrue();
});
