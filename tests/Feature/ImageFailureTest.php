<?php

use App\Actions\Images\ImageUploadAction;
use App\Jobs\PerformImageConversionsJob;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Queue::fake();
    Storage::fake('photographs');
    Storage::fake('local');
    $this->upload = app(ImageUploadAction::class);
});

it('rolls back failed attachment even after the new file has been written', function (bool $replace) {
    $old = $replace ? $this->upload->stageImageFile(UploadedFile::fake()->image('old.jpg'), 'Original', caption: 'Keep me') : null;
    $files = Storage::disk('photographs')->allFiles();
    Event::listen(MediaHasBeenAddedEvent::class, function () {
        throw new RuntimeException('private failure');
    });
    try {
        $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg'), 'New', image: $old);
        $this->fail('The upload should fail');
    } catch (ValidationException $e) {
        expect($e->errors()['image'])->toBe(['Unable to save the image. Please try again.']);
    }
    expect(Storage::disk('photographs')->allFiles())->toBe($files)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(Image::count())->toBe((int) $replace)
        ->and(Media::count())->toBe((int) $replace);
    if ($old) {
        expect($old->fresh()->caption)->toBe('Keep me')->and($old->fresh()->slug)->toBe('original');
    }
})->with([false, true]);

it('does not persist a photo on storage write failure', function () {
    $disk = Mockery::mock(Storage::disk('photographs'))->makePartial();
    $disk->shouldReceive('put')->once()->andReturn(false);
    Storage::set('photographs', $disk);
    expect(fn () => $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg'), 'New'))->toThrow(ValidationException::class);
    expect(Image::count())->toBe(0)->and(Media::count())->toBe(0);
    Queue::assertNothingPushed();
});

it('does not attach media if database persistence fails', function () {
    Image::created(function () {
        throw new RuntimeException('private error');
    });
    expect(fn () => $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg'), 'New'))->toThrow(ValidationException::class);
    expect(Image::count())->toBe(0)->and(Storage::disk('photographs')->allFiles())->toBe([]);
    Queue::assertNothingPushed();
});

it('rejects corrupt uploads and duplicate slugs without writing files', function () {
    Image::create(['title' => 'New', 'filename' => 'new.jpg']);
    expect(fn () => $this->upload->stageImageFile(UploadedFile::fake()->createWithContent('bad.jpg', 'abc'), 'Bad'))->toThrow(ValidationException::class);
    expect(fn () => $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg'), 'New!'))->toThrow(ValidationException::class, 'An image already uses the slug generated from this title.');
    expect(Image::count())->toBe(1)->and(Storage::disk('photographs')->allFiles())->toBe([]);
});

it('records dimensions and schedules conversions after commit', function () {
    $image = $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg', 400, 200), 'New');
    $media = $image->getFirstMedia('images');
    expect($media->getCustomProperty('width'))->toBe(400)->and($media->getCustomProperty('height'))->toBe(200);
    Queue::assertPushed(PerformImageConversionsJob::class, fn ($job) => $job->afterCommit === true);
});
