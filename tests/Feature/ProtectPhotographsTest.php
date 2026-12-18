<?php

use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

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
    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain('Conflicting private JPEG. Both files retained.')->assertFailed();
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
    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain('Missing or invalid JPEG or size mismatch.')->assertFailed();
    expect($this->media->fresh()->disk)->toBe('public')->and($this->private->allFiles())->toBe([]);
});

it('refuses a damaged or size-mismatched master without moving it', function (bool $corrupt) {
    $bytes = $corrupt ? str_repeat('x', strlen($this->bytes)) : $this->bytes.'extra';
    $this->public->put($this->path, $bytes);

    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain('Missing or invalid JPEG or size mismatch.')->assertFailed();

    expect($this->media->fresh()->disk)->toBe('public')
        ->and($this->public->get($this->path))->toBe($bytes)
        ->and($this->private->allFiles())->toBe([]);
})->with(['invalid JPEG of expected size' => true, 'unexpected size' => false]);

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

it('reports missing media and unexpected public files without deleting them', function () {
    $missing = Image::create(['title' => 'Missing', 'filename' => 'missing.jpg']);
    $this->public->put('9876/unknown.jpg', 'unclaimed');

    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain('Review remaining public files in 9876 before reopening access.')
        ->expectsOutputToContain("Image {$missing->id}: missing media row")
        ->expectsOutputToContain('Finished with 2 failures.')->assertFailed();

    expect($this->public->get('9876/unknown.jpg'))->toBe('unclaimed')
        ->and($this->media->fresh()->disk)->toBe('photographs');
});

it('refuses unexpected legacy media references before copying', function (array $attributes) {
    $this->image->media()->update($attributes);

    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain("Media {$this->media->id}: Unexpected collection, disk or filename.")
        ->assertFailed();

    expect($this->public->get($this->path))->toBe($this->bytes)->and($this->private->allFiles())->toBe([]);
    $this->assertDatabaseHas('media', ['id' => $this->media->id, ...$attributes]);
})->with([
    'collection' => [['collection_name' => 'other']],
    'master disk' => [['disk' => 'local']],
    'conversion disk' => [['conversions_disk' => 'local']],
    'mismatched name' => [['file_name' => 'different.jpg']],
]);

it('preserves the public master and removes partial copies on transfer failure', function (string $failure) {
    $public = Mockery::mock($this->public)->makePartial();
    $private = Mockery::mock($this->private)->makePartial();
    Storage::set('public', $public);
    Storage::set('photographs', $private);
    $stream = $failure === 'read' ? null : $this->public->readStream($this->path);
    $public->shouldReceive('readStream')->once()->with($this->path)->andReturn($stream);
    $part = $this->path.'.part';
    match ($failure) {
        'read' => $private->shouldNotReceive('put'),
        'write' => $private->shouldReceive('put')->once()->with($part, $stream)->andReturn(false),
        'checksum' => $private->shouldReceive('checksum')->once()->andReturn('mismatch'),
        'move' => $private->shouldReceive('move')->once()->with($part, $this->path)->andReturn(false),
    };

    $message = $failure === 'read' ? 'Unable to read' : 'Copy failed for';
    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain("Media {$this->media->id}: $message $this->path")->assertFailed();

    expect(is_resource($stream))->toBeFalse()
        ->and($this->public->get($this->path))->toBe($this->bytes)
        ->and($this->private->allFiles())->toBe([])
        ->and($this->media->fresh()->disk)->toBe('public');
})->with(['read', 'write', 'checksum', 'move']);

it('keeps the migrated references if public cleanup fails and retries deletion safely', function () {
    $public = Mockery::mock($this->public)->makePartial();
    $public->shouldReceive('delete')->once()->with($this->path)->andReturn(false);
    Storage::set('public', $public);

    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain("Cannot remove legacy file $this->path")->assertFailed();

    expect($this->media->fresh()->disk)->toBe('photographs')
        ->and($this->private->get($this->path))->toBe($this->bytes)
        ->and($this->public->get($this->path))->toBe($this->bytes);

    Storage::set('public', $this->public);
    $this->artisan('app:protect-photographs')->assertSuccessful();
    $this->public->assertMissing($this->path);
    expect($this->private->get($this->path))->toBe($this->bytes);
});

it('keeps public references when the converter returns without writing a thumbnail', function () {
    $this->mock(FileManipulator::class)->shouldReceive('performConversions')->once()->andReturnSelf();

    $this->artisan('app:protect-photographs')->expectsOutputToContain('Cannot verify thumbnail')->assertFailed();

    expect($this->media->fresh()->disk)->toBe('public')
        ->and($this->media->fresh()->generated_conversions)->toBe($this->media->generated_conversions)
        ->and($this->public->get($this->path))->toBe($this->bytes);
});

it('rolls back a failed reference rewrite and continues indexing other content', function () {
    $post = BlogPost::factory()->create();
    $page = Page::factory()->create();
    $legacy = "![Old](/storage/$this->path)";
    BlogPost::whereKey($post)->update(['body' => $legacy]);
    Page::whereKey($page)->update(['body' => $legacy]);
    BlogPost::updated(function () {
        throw new RuntimeException('Rewrite interrupted');
    });

    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain(BlogPost::class." {$post->id}: Rewrite interrupted")
        ->expectsOutputToContain('Finished with 1 failures.')->assertFailed();

    expect($post->fresh()->body)->toBe($legacy)->and($post->images()->count())->toBe(0)
        ->and($page->fresh()->body)->not->toContain('/storage/')
        ->and($page->images()->sole()->id)->toBe($this->image->id);
});

it('rolls back storage references when the database rejects the migration', function () {
    $status = $this->image->fresh()->status;
    DB::statement("CREATE TRIGGER reject_storage BEFORE UPDATE OF disk ON media BEGIN SELECT RAISE(ABORT, 'storage write failed'); END");

    $this->artisan('app:protect-photographs')->expectsOutputToContain('storage write failed')->assertFailed();

    expect($this->media->fresh()->disk)->toBe('public')
        ->and($this->media->fresh()->conversions_disk)->toBe($this->media->conversions_disk)
        ->and($this->image->fresh()->status)->toBe($status)
        ->and($this->public->get($this->path))->toBe($this->bytes);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('keeps the original recoverable when the media model declines the storage update', function () {
    // Reuse verified conversions so the only pending write is the storage change.
    $this->artisan('app:protect-photographs')->assertSuccessful();
    $this->public->put($this->path, $this->bytes);
    $this->image->media()->update(['disk' => 'public', 'conversions_disk' => 'public']);
    config(['media-library.media_model' => RefusingStorageUpdateMedia::class]);

    $this->artisan('app:protect-photographs')
        ->expectsOutputToContain('Unable to save storage references.')->assertFailed();

    expect($this->media->fresh()->disk)->toBe('public')
        ->and($this->public->get($this->path))->toBe($this->bytes);
});

class RefusingStorageUpdateMedia extends Media
{
    protected $table = 'media';

    public function saveQuietly(array $options = []): bool
    {
        return false;
    }
}
