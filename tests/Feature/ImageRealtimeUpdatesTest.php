<?php

use App\Actions\Users\RevokeSessionsAction;
use App\Actions\Users\UpdatePermissionsAction;
use App\Data\PermissionBitmap;
use App\Enums\ImageStatus;
use App\Events\ImageStatusUpdated;
use App\Jobs\PerformImageConversionsJob;
use App\Models\Image;
use App\Models\User;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Pusher\Pusher;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake('photographs');
    $pusher = $this->pusher = Mockery::mock(Pusher::class);
    Broadcast::extend('reverb', static fn () => new PusherBroadcaster($pusher));

    // Channels were registered against the null broadcaster during test boot.
    config(['broadcasting.default' => 'reverb']);
    require base_path('routes/channels.php');

    $this->image = Image::create(['filename' => 'photo.jpg', 'title' => 'Test photo']);
    $this->media = $this->image->media()->create([
        'collection_name' => 'images',
        'name' => 'photo',
        'file_name' => 'photo.jpg',
        'mime_type' => 'image/jpeg',
        'disk' => 'photographs',
        'conversions_disk' => 'photographs',
        'size' => 100,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);
});

it('broadcasts processing and completion after all conversions are generated', function () {
    Event::fake([ImageStatusUpdated::class]);

    $manipulator = Mockery::mock(FileManipulator::class);
    $manipulator->shouldReceive('performConversions')->once()
        ->andReturnUsing(function (ConversionCollection $conversions, Media $media) use ($manipulator) {
            expect($this->image->fresh()->status)->toBe(ImageStatus::PROCESSING);

            foreach (['thumbnail', 'large', 'medium', 'small'] as $conversion) {
                $path = $media->getPathRelativeToRoot($conversion);
                Storage::disk('photographs')->makeDirectory(dirname($path));
                imagewebp(imagecreatetruecolor(10, 10), $media->getPath($conversion));
                $media->markAsConversionGenerated($conversion);
            }

            return $manipulator;
        });

    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);
    $job->handle($manipulator);

    expect($this->image->fresh()->status)->toBe(ImageStatus::COMPLETE);
    Event::assertDispatched(ImageStatusUpdated::class, fn ($event) => $event->imageSlug === $this->image->slug && $event->status === ImageStatus::PROCESSING);
    Event::assertDispatched(ImageStatusUpdated::class, fn ($event) => $event->imageSlug === $this->image->slug && $event->status === ImageStatus::COMPLETE);
    Event::assertDispatchedTimes(ImageStatusUpdated::class, 2);
});

it('broadcasts processing immediately before conversions run', function () {
    $broadcasted = false;
    $this->pusher->shouldReceive('trigger')->once()
        ->with(['private-admin.images'], ImageStatusUpdated::class, Mockery::on(
            function (array $payload) use (&$broadcasted) {
                $broadcasted = $payload['imageSlug'] === $this->image->slug
                    && ! array_key_exists('imageId', $payload)
                    && $payload['status'] === ImageStatus::PROCESSING;

                return $broadcasted;
            }
        ), [])
        ->andReturn((object) []);

    $manipulator = Mockery::mock(FileManipulator::class);
    $manipulator->shouldReceive('performConversions')->once()
        ->andReturnUsing(function () use (&$broadcasted) {
            expect($broadcasted)->toBeTrue();
            expect($this->image->fresh()->status)->toBe(ImageStatus::PROCESSING);

            $this->actingAsAdmin()
                ->get(route('admin.photos.index'))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('images.data.0.status', 'processing'));

            throw new RuntimeException('Stop after checking processing');
        });

    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);

    expect(fn () => $job->handle($manipulator))
        ->toThrow(RuntimeException::class, 'Stop after checking processing');
});

it('does not mark incomplete conversions as complete', function () {
    Event::fake([ImageStatusUpdated::class]);
    $manipulator = Mockery::mock(FileManipulator::class);
    $manipulator->shouldReceive('performConversions')->once()->andReturnSelf();
    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);

    expect(fn () => $job->handle($manipulator))->toThrow(RuntimeException::class);
    expect($this->image->fresh()->status)->toBe(ImageStatus::PROCESSING);
    Event::assertNotDispatched(ImageStatusUpdated::class, fn ($event) => $event->status === ImageStatus::COMPLETE);
});

it('broadcasts terminal conversion failures', function () {
    Event::fake([ImageStatusUpdated::class]);
    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);
    $job->failed(new RuntimeException('Conversion failed'));

    expect($this->image->fresh()->status)->toBe(ImageStatus::FAILED);
    Event::assertDispatched(ImageStatusUpdated::class, fn ($event) => $event->imageSlug === $this->image->slug && $event->status === ImageStatus::FAILED);
});

it('serves the thumbnail webp URL only once that conversion is generated', function () {
    $this->actingAsAdmin()->get(route('admin.photos.index'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/photos/index')
            ->where('images.data.0.thumbnail', null)
            ->where('images.data.0.url', null)
            ->where('images.data.0.alt_text', null)
            ->where('images.data.0.status', 'staged'));

    $this->media->markAsConversionGenerated('thumbnail');
    $this->image->update(['status' => ImageStatus::COMPLETE]);

    $this->get(route('admin.photos.index'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/photos/index')
            ->where('images.data.0.thumbnail', $this->media->getUrl('thumbnail'))
            ->where('images.data.0.url', null)
            ->where('images.data.0.status', 'complete'));
});

it('allows authenticated admins to subscribe to image updates', function () {
    $this->pusher->shouldReceive('authorizeChannel')->once()
        ->with('private-admin.images', '123.456')
        ->andReturn('{"auth":"test-signature"}');

    $this->actingAsAdmin()
        ->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-admin.images',
        ])->assertOk()->assertJsonStructure(['auth']);
});

it('rejects image subscriptions before two-factor verification', function () {
    $this->pusher->shouldNotReceive('authorizeChannel');

    $this->actingAs(User::factory()->administrator()->withTwoFactor()->create())
        ->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-admin.images',
        ])->assertForbidden();
});

it('rejects guest subscriptions to image updates', function () {
    $this->pusher->shouldNotReceive('authorizeChannel');

    $this->postJson('/broadcasting/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'private-admin.images',
    ])->assertForbidden();
});

it('ignores a superseded media job including its failure callback', function () {
    Event::fake([ImageStatusUpdated::class]);
    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);
    $this->image->media()->delete();
    $job->failed(new RuntimeException('Old conversion'));
    expect($job->handle(Mockery::mock(FileManipulator::class)))->toBeFalse()
        ->and($this->image->fresh()->status)->toBe(ImageStatus::STAGED);
    Event::assertNotDispatched(ImageStatusUpdated::class);
});

it('registers all required conversions and prefers the medium preview', function () {
    $names = ConversionCollection::createForMedia($this->media)->map(fn ($conversion) => $conversion->getName())->all();
    expect($names)->toEqualCanonicalizing(['thumbnail', 'large', 'medium', 'small']);
    $this->media->markAsConversionGenerated('medium');
    $this->actingAsAdmin()->get('/admin/photos')->assertInertia(fn (Assert $p) => $p->where('images.data.0.url', $this->media->getUrl('medium')));
});

it('blocks stale image subscriptions and signs the new generation for remaining readers', function () {
    $reader = User::factory()->withTwoFactor()->create(['permissions' => '40']);
    $manager = User::factory()->administrator()->withTwoFactor()->create();
    $subscribe = ['socket_id' => '123.456', 'channel_name' => 'private-admin.images'];
    $this->actingAs($reader)->withSession(['auth.two_factor_user' => $reader->id]);
    $this->pusher->shouldReceive('authorizeChannel')->once()->with('private-admin.images', '123.456')->andReturn('{"auth":"signature"}');
    $this->postJson('/broadcasting/auth', $subscribe)->assertOk();
    app(UpdatePermissionsAction::class)->handle($manager, $reader, PermissionBitmap::fromHex('00'));
    $next = (new ImageStatusUpdated('lake', ImageStatus::COMPLETE))->broadcastOn()[0]->name;
    expect($next)->not->toBe($subscribe['channel_name']);
    $this->actingAs($reader->fresh())->postJson('/broadcasting/auth', [...$subscribe, 'channel_name' => $next])->assertForbidden();
    $this->actingAs($manager)->withSession(['auth.two_factor_user' => $manager->id])->postJson('/broadcasting/auth', $subscribe)->assertForbidden();
    $this->pusher->shouldReceive('authorizeChannel')->once()->with($next, '123.456')->andReturn('{"auth":"signature"}');
    $this->postJson('/broadcasting/auth', [...$subscribe, 'channel_name' => $next])->assertOk();
});

it('denies unverified and revoked image subscriptions even with a valid factor marker', function () {
    $unverified = User::factory()->administrator()->unverified()->withTwoFactor()->create();
    $subscribe = ['socket_id' => '123.456', 'channel_name' => 'private-admin.images'];
    $this->pusher->shouldNotReceive('authorizeChannel');
    $this->actingAs($unverified)->withSession(['auth.two_factor_user' => $unverified->id])->postJson('/broadcasting/auth', $subscribe)->assertForbidden();
    $user = User::factory()->administrator()->withTwoFactor()->create();
    app(RevokeSessionsAction::class)->handle($user);
    $this->actingAs($user->fresh())->withSession(['auth.two_factor_user' => $user->id, 'auth.session_version' => 0])
        ->postJson('/broadcasting/auth', $subscribe)->assertForbidden();
    $next = (new ImageStatusUpdated('lake', ImageStatus::COMPLETE))->broadcastOn()[0]->name;
    expect($next)->not->toBe($subscribe['channel_name']);
});

it('skips conversions on a public disk without broadcasting a status change', function (string $column) {
    Event::fake([ImageStatusUpdated::class]);
    $this->media->update([$column => 'public']);
    $manipulator = Mockery::mock(FileManipulator::class);
    $manipulator->shouldNotReceive('performConversions');

    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);

    expect($job->handle($manipulator))->toBeFalse()->and($this->image->fresh()->status)->toBe(ImageStatus::STAGED);
    Event::assertNotDispatched(ImageStatusUpdated::class);
})->with(['disk', 'conversions_disk']);

it('does not broadcast completion if the media disappears during conversion', function () {
    Event::fake([ImageStatusUpdated::class]);
    $manipulator = Mockery::mock(FileManipulator::class);
    $manipulator->shouldReceive('performConversions')->once()->andReturnUsing(function () use ($manipulator) {
        $this->image->media()->delete();

        return $manipulator;
    });

    $job = new PerformImageConversionsJob(new ConversionCollection, $this->media);

    expect($job->handle($manipulator))->toBeFalse();
    Event::assertDispatched(ImageStatusUpdated::class, fn ($event) => $event->status === ImageStatus::PROCESSING);
    Event::assertNotDispatched(ImageStatusUpdated::class, fn ($event) => $event->status === ImageStatus::COMPLETE);
});
