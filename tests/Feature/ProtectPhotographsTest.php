<?php

use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

beforeEach(function () {
    Queue::fake();
    $this->public = Storage::fake('public');
    $this->private = Storage::fake('photographs');
    $this->image = Image::create(['filename' => 'old.jpg', 'title' => 'Old']);
    $this->media = $this->image->addMedia(UploadedFile::fake()->image('old.jpg', 100, 50))->toMediaCollection('images', 'public');
    $this->path = $this->media->getPathRelativeToRoot();
    $this->bytes = $this->public->get($this->path);
});

it('inspects without writes and migrates old references and unsafe derivatives once', function () {
    $path = $this->media->getPathRelativeToRoot('small');
    $this->public->put($path, 'EXIF GPS');
    $this->media->markAsConversionGenerated('small');
    $post = BlogPost::factory()->create(['published_at' => now()]);
    $page = Page::factory()->create(['published_at' => now()]);
    BlogPost::whereKey($post)->update(['body' => "![Old](/storage/$this->path)"]);
    Page::whereKey($page)->update(['body' => '![View]('.url('/storage/'.$path).')']);
    $this->artisan('app:protect-photographs --dry-run')->assertSuccessful();
    expect($this->private->allFiles())->toBe([])->and($this->media->fresh()->disk)->toBe('public')
        ->and($post->fresh()->body)->toContain('/storage/')->and($post->images()->count())->toBe(0);
    $this->public->assertExists([$this->path, $path]);

    $this->artisan('app:protect-photographs')->assertSuccessful();
    $media = $this->image->fresh()->getFirstMedia('images');
    expect($media->id)->toBe($this->media->id)->and($media->disk)->toBe('photographs')
        ->and($media->conversions_disk)->toBe('photographs')->and($this->private->get($this->path))->toBe($this->bytes)
        ->and($this->public->allFiles())->toBe([])->and($this->private->get($path))->not->toContain('EXIF');
    foreach ([$post, $page] as $record) {
        expect($record->fresh()->body)->toContain($media->getUrl('medium'))->and($record->images()->sole()->id)->toBe($this->image->id);
    }
    $this->get(route('photographs.show', [$this->image->id, 'small']))->assertOk();
    $this->artisan('app:protect-photographs')->expectsOutputToContain('regenerate 0')->assertSuccessful();
    expect($this->private->get($this->path))->toBe($this->bytes);
});

it('preserves conflicting copies and resumes after an interrupted transfer', function () {
    $this->private->put($this->path, 'conflicting');
    $this->artisan('app:protect-photographs')->assertFailed();
    expect($this->media->fresh()->disk)->toBe('public')->and($this->public->get($this->path))->toBe($this->bytes)
        ->and($this->private->get($this->path))->toBe('conflicting');
    $this->private->put($this->path, $this->bytes);
    $this->image->delete();
    $this->artisan('app:protect-photographs')->assertSuccessful();
    $this->public->assertMissing($this->path);
    $this->public->put($this->path, $this->bytes);
    $this->artisan('app:protect-photographs')->assertSuccessful();
    $this->public->assertMissing($this->path);
    expect($this->private->get($this->path))->toBe($this->bytes);
});

it('reports a missing master without changing the row', function () {
    $this->public->delete($this->path);
    $this->artisan('app:protect-photographs')->assertFailed();
    expect($this->media->fresh()->disk)->toBe('public')->and($this->private->allFiles())->toBe([]);
});

it('reuses verified WebP bytes and leaves the public references recoverable on a conversion error', function () {
    $path = $this->media->getPathRelativeToRoot('thumbnail');
    $this->public->makeDirectory(dirname($path));
    $pixels = imagecreatetruecolor(300, 300);
    imagefill($pixels, 0, 0, imagecolorallocate($pixels, 12, 98, 75));
    imagewebp($pixels, $this->public->path($path));
    $this->media->markAsConversionGenerated('thumbnail');
    $expected = $this->public->get($path);
    $fail = true;
    Event::listen(ConversionHasBeenCompletedEvent::class, function () use (&$fail): void {
        if ($fail) {
            throw new RuntimeException('Conversion interrupted');
        }
    });
    $this->artisan('app:protect-photographs')->assertFailed();
    expect($this->media->fresh()->disk)->toBe('public')->and($this->public->get($this->path))->toBe($this->bytes)
        ->and($this->public->get($path))->toBe($expected);

    $fail = false;
    $this->artisan('app:protect-photographs')->assertSuccessful();
    $this->public->assertMissing([$path, $this->path]);
    expect($this->private->get($path))->toBe($expected)->and($this->private->get($this->path))->toBe($this->bytes);
});
