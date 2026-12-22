<?php

use App\Actions\Images\ImageUploadAction;
use App\Enums\ImageStatus;
use App\Models\Image;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\Conversions\FileManipulator;

beforeEach(function () {
    Storage::fake('photographs');
    config([
        'queue.default' => 'database',
        'media-library.queue_connection_name' => 'database',
        'queue.failed.driver' => 'null',
    ]);
});

/** Change a JPEG frame header without allocating a large bitmap. */
function submissionJpeg(int $width, int $height, int $bytesToReport = 1024): UploadedFile
{
    $bytes = UploadedFile::fake()->image('small.jpg')->get();
    $frame = strpos($bytes, "\xFF\xC0");
    expect($frame)->not->toBeFalse();

    $file = UploadedFile::fake()->createWithContent('photo.jpg', substr_replace(
        $bytes, pack('nn', $height, $width), $frame + 5, 4,
    ));
    $file->sizeToReport = $bytesToReport;

    return $file;
}

it('validates image dimensions and size before accepting a submission', function (int $width, int $height, int $bytes, bool $accepted) {
    $this->actingAsAdmin();
    $response = $this->postJson(route('admin.photos.store'), [
        'title' => 'Boundary',
        'image' => submissionJpeg($width, $height, $bytes),
    ]);

    if ($accepted) {
        $response->assertRedirect();
        $media = Image::sole()->getFirstMedia('images');
        expect($media->getCustomProperty('width'))->toBe($width)
            ->and($media->getCustomProperty('height'))->toBe($height);
        $this->assertDatabaseCount('jobs', 1);
    } else {
        $response->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseEmpty('images');
        $this->assertDatabaseEmpty('media');
        $this->assertDatabaseEmpty('jobs');
        $this->assertDatabaseEmpty('image_submission_times');
        expect(Storage::disk('photographs')->allFiles())->toBe([]);
    }
})->with([
    'landscape and exact pixel and byte limits' => [6000, 4000, 25 * 1024 * 1024, true],
    'portrait' => [4000, 6000, 1024, true],
    'longest edge' => [6001, 3000, 1024, false],
    'shortest edge' => [4001, 5000, 1024, false],
    'file size' => [100, 100, 25 * 1024 * 1024 + 1, false],
]);

it('applies the configured pixel cap independently of the edges', function () {
    config(['queue.image_processing.pixels' => 20000]);
    $this->actingAsAdmin();
    $this->postJson(route('admin.photos.store'), [
        'title' => 'Over', 'image' => submissionJpeg(201, 100),
    ])->assertUnprocessable()->assertJsonValidationErrors('image');
    $this->postJson(route('admin.photos.store'), [
        'title' => 'Exact', 'image' => submissionJpeg(200, 100),
    ])->assertRedirect();
});

it('shares the rate limit across uploads and replacements and permits metadata updates', function () {
    $this->freezeTime();
    $this->actingAsAdmin();
    $this->postJson(route('admin.photos.store'), [
        'title' => 'Original', 'image' => submissionJpeg(100, 100),
    ])->assertRedirect();
    $image = Image::sole();
    $path = $image->getFirstMedia('images')->getPathRelativeToRoot();
    $files = Storage::disk('photographs')->allFiles();

    $this->putJson(route('admin.photos.update', $image), [
        'title' => 'Rejected', 'image' => submissionJpeg(100, 100),
    ])->assertStatus(429)->assertJsonValidationErrors('image');
    $this->putJson(route('admin.photos.update', $image), [
        'title' => 'Oversized', 'image' => submissionJpeg(6001, 100),
    ])->assertUnprocessable()->assertJsonValidationErrors('image');
    expect($image->fresh()->title)->toBe('Original')
        ->and(Storage::disk('photographs')->allFiles())->toBe($files);
    $this->assertDatabaseCount('jobs', 1);
    $this->assertDatabaseCount('media', 1);
    $this->putJson(route('admin.photos.update', $image), [
        'title' => 'Original', 'caption' => 'New caption',
    ])->assertRedirect();

    $this->travel(60)->seconds();
    $this->putJson(route('admin.photos.update', $image), [
        'title' => 'Replacement', 'image' => submissionJpeg(100, 100),
    ])->assertRedirect();
    Storage::disk('photographs')->assertMissing($path);
    $this->postJson(route('admin.photos.store'), [
        'title' => 'Too soon', 'image' => submissionJpeg(100, 100),
    ])->assertStatus(429);

    // The superseded job still owns its slot until the worker discards it.
    $this->assertDatabaseCount('jobs', 2);
    app('queue.worker')->runNextJob('database', 'default', new WorkerOptions(sleep: 0));
    $this->assertDatabaseCount('jobs', 1);
    expect($image->fresh()->status)->toBe(ImageStatus::STAGED);
});

it('checks capacity per user and across all users, including reserved jobs', function () {
    config(['queue.image_processing.total' => 4, 'queue.image_processing.submission_interval' => 0]);
    $first = User::factory()->create();
    $second = User::factory()->create();
    $upload = app(ImageUploadAction::class);
    foreach (range(1, 3) as $number) {
        $upload->stageImageFile(UploadedFile::fake()->image('photo.jpg'), "Photo {$number}", submittedBy: $first->id);
    }
    $active = Queue::connection('database')->pop();
    expect($active)->not->toBeNull();
    expect(fn () => $upload->stageImageFile(UploadedFile::fake()->image('photo.jpg'), 'Fourth', submittedBy: $first->id))
        ->toThrow(ValidationException::class, 'Your image processing queue is full.');
    $upload->stageImageFile(UploadedFile::fake()->image('photo.jpg'), 'Other user', submittedBy: $second->id);
    expect(fn () => $upload->stageImageFile(UploadedFile::fake()->image('photo.jpg'), 'Fifth', submittedBy: $second->id))
        ->toThrow(ValidationException::class, 'The image processing queue is full.');
    $this->assertDatabaseCount('images', 4);
    $this->assertDatabaseCount('media', 4);
    $this->assertDatabaseCount('jobs', 4);

    $active->fire();
    $this->assertDatabaseCount('jobs', 3);
    expect(Image::where('slug', 'photo-1')->sole()->status)->toBe(ImageStatus::COMPLETE);
    $upload->stageImageFile(UploadedFile::fake()->image('photo.jpg'), 'Freed slot', submittedBy: $first->id);
    $this->assertDatabaseCount('jobs', 4);
});

it('recovers an interrupted reservation and releases capacity when conversion retries are exhausted', function () {
    Exceptions::fake();
    $image = app(ImageUploadAction::class)->stageImageFile(
        UploadedFile::fake()->image('photo.jpg'), 'Retry', submittedBy: User::factory()->create()->id,
    );
    $interrupted = Queue::connection('database')->pop();
    expect($interrupted)->not->toBeNull();
    expect($interrupted->timeout())->toBe(60)->and($interrupted->maxTries())->toBe(4);
    $this->assertDatabaseCount('jobs', 1);
    expect(Queue::connection('database')->pop())->toBeNull();
    $this->travel(config('queue.connections.database.retry_after'))->seconds();
    $this->mock(FileManipulator::class)->shouldReceive('performConversions')->times(3)->andThrow(new RuntimeException('Conversion failed'));

    foreach (range(2, 4) as $attempt) {
        app('queue.worker')->runNextJob('database', 'default', new WorkerOptions(sleep: 0));
        $this->assertDatabaseCount('jobs', $attempt < 4 ? 1 : 0);
        expect($image->fresh()->status)->toBe($attempt < 4 ? ImageStatus::PROCESSING : ImageStatus::FAILED);
    }
});

it('rolls back image, queue row, and rate limit when enqueue fails', function (bool $replacing) {
    Exceptions::fake();
    $this->actingAsAdmin();
    $image = $replacing ? app(ImageUploadAction::class)->stageImageFile(
        UploadedFile::fake()->image('original.jpg'), 'Original',
    ) : null;
    $files = Storage::disk('photographs')->allFiles();
    $jobs = DB::table('jobs')->count();
    $fail = true;
    Event::listen(JobQueued::class, function () use (&$fail) {
        if ($fail) {
            throw new RuntimeException('Enqueue failed after inserting the job');
        }
    });
    $rejected = $this->json($replacing ? 'PUT' : 'POST', $image ? route('admin.photos.update', $image) : route('admin.photos.store'), [
        'title' => 'Rollback', 'image' => submissionJpeg(100, 100),
    ]);
    $rejected->assertUnprocessable()->assertJsonValidationErrors('image');
    $this->assertDatabaseCount('images', (int) $replacing);
    $this->assertDatabaseCount('media', (int) $replacing);
    $this->assertDatabaseCount('jobs', $jobs);
    $this->assertDatabaseEmpty('image_submission_times');
    expect(Storage::disk('photographs')->allFiles())->toBe($files);
    if ($image) {
        expect($image->fresh()->title)->toBe('Original');
    }

    $fail = false;
    $this->postJson(route('admin.photos.store'), [
        'title' => 'Retry immediately', 'image' => submissionJpeg(100, 100),
    ])->assertRedirect();
})->with([false, true]);

it('rolls back the submission and its capacity when the enclosing write fails', function () {
    $user = User::factory()->create();
    expect(fn () => DB::transaction(function () use ($user) {
        app(ImageUploadAction::class)->stageImageFile(
            UploadedFile::fake()->image('photo.jpg'), 'Roll back', submittedBy: $user->id,
        );
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('image_submission_times', 1);

        throw new RuntimeException('Rollback');
    }))->toThrow(RuntimeException::class, 'Rollback');
    $this->assertDatabaseEmpty('jobs');
    $this->assertDatabaseEmpty('images');
    $this->assertDatabaseEmpty('media');
    $this->assertDatabaseEmpty('image_submission_times');
    expect(Storage::disk('photographs')->allFiles())->toBe([]);
});
