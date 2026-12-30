<?php

use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use App\Models\PhotoBook;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('records dated publication decisions for editorial content', function (string $route, string $targetType, string $model) {
    $this->actingAsAdmin();
    $this->travelTo(now()->startOfMinute());
    $actor = auth()->id();
    $publishedAt = now()->format('Y-m-d H:i:s');
    $firstSchedule = now()->addDay()->format('Y-m-d H:i:s');
    $secondSchedule = now()->addDays(2)->format('Y-m-d H:i:s');
    $payload = [
        'title' => 'Private editorial title',
        'summary' => 'Private summary',
        'body' => 'Private editorial body',
        'published_at' => $publishedAt,
        'password' => 'synthetic-password',
        'correlation_id' => 'caller-supplied-correlation',
    ];

    $this->postJson(route("admin.$route.store"), $payload, ['X-Request-ID' => 'caller-request-id'])->assertCreated();
    $resource = $model::query()->sole();
    $update = route("admin.$route.update", $resource);

    $this->getJson(route("admin.$route.show", $resource))->assertOk();
    $this->putJson($update, $payload)->assertOk();
    $this->putJson($update, [...$payload, 'body' => 'Metadata-only audit exclusion'])->assertOk();
    expect(DB::table('editorial_audits')->count())->toBe(1);

    $this->putJson($update, [...$payload, 'published_at' => $firstSchedule])->assertOk();
    $this->putJson($update, [...$payload, 'published_at' => $secondSchedule])->assertOk();
    $this->putJson($update, [...$payload, 'published_at' => null])->assertOk();
    $this->deleteJson(route("admin.$route.destroy", $resource))->assertNoContent();
    $this->assertSoftDeleted($resource);

    $rows = DB::table('editorial_audits')->orderBy('id')->get();
    expect($rows->pluck('event')->all())->toBe([
        'published', 'withdrawn', 'publication-schedule-changed', 'publication-schedule-changed',
        'publication-schedule-changed', 'deleted',
    ])->and($rows[1]->correlation_id)->toBe($rows[2]->correlation_id)
        ->and($rows[3]->previous_publication_at)->toBe($firstSchedule)
        ->and($rows[3]->publication_at)->toBe($secondSchedule)
        ->and($rows[4]->publication_at)->toBeNull();

    foreach ($rows as $row) {
        expect((array) $row)->toHaveKeys(['id', 'actor_id', 'event', 'target_type', 'target_id', 'outcome', 'correlation_id', 'previous_publication_at', 'publication_at', 'created_at'])
            ->toHaveCount(10)
            ->and($row->actor_id)->toBe($actor)
            ->and($row->target_type)->toBe($targetType)
            ->and($row->target_id)->toBe($resource->id)
            ->and($row->outcome)->toBe('success')
            ->and($row->created_at)->toBe($publishedAt)
            ->and(Str::isUuid($row->correlation_id))->toBeTrue();
    }
})->with([
    'blog post' => ['blog-posts', 'blog-post', BlogPost::class],
    'standalone page' => ['pages', 'page', Page::class],
]);

it('records photo book publication on create and update, withdrawal and deletion', function () {
    $this->actingAsAdmin();
    $payload = ['title' => 'Book', 'description' => 'Private description', 'image_slugs' => [], 'published' => true];

    $this->postJson(route('admin.photo-books.store'), $payload)->assertRedirect();
    $book = PhotoBook::query()->sole();
    $update = route('admin.photo-books.update', $book);
    $this->putJson($update, [...$payload, 'description' => 'Edited description'])->assertRedirect();
    $this->putJson($update, [...$payload, 'published' => false])->assertRedirect();
    $this->putJson($update, $payload)->assertRedirect();
    $this->deleteJson(route('admin.photo-books.destroy', $book))->assertRedirect();
    $this->assertSoftDeleted($book);

    $rows = DB::table('editorial_audits')->orderBy('id')->get();
    expect($rows->pluck('event')->all())->toBe(['published', 'withdrawn', 'published', 'deleted'])
        ->and($rows->pluck('target_type')->unique()->all())->toBe(['photo-book'])
        ->and($rows->pluck('target_id')->unique()->all())->toBe([$book->id])
        ->and($rows->pluck('actor_id')->unique()->all())->toBe([auth()->id()]);
    expect($rows->toJson())->not->toContain('Private description', 'Edited description');
});

it('audits individual and bulk photograph deletion with server-generated request correlation', function () {
    $this->actingAsAdmin();
    $images = collect(['Single', 'First', 'Second'])->map(fn (string $title) => Image::create([
        'title' => $title, 'filename' => 'private.jpg', 'exif_data' => ['GPS' => 'private GPS'], 'caption' => 'private caption',
    ]));

    $this->deleteJson(route('admin.photos.delete', $images[0]))->assertRedirect();
    $this->deleteJson(route('admin.photos.deleteSelected'), ['slugs' => [$images[1]->slug, $images[2]->slug]])->assertRedirect();

    $rows = DB::table('editorial_audits')->orderBy('id')->get();
    expect($rows->pluck('event')->all())->toBe(['deleted', 'bulk-deleted', 'bulk-deleted'])
        ->and($rows->pluck('target_type')->unique()->all())->toBe(['photograph'])
        ->and($rows->pluck('target_id')->all())->toBe($images->pluck('id')->all())
        ->and($rows->pluck('actor_id')->unique()->all())->toBe([auth()->id()])
        ->and($rows[1]->correlation_id)->toBe($rows[2]->correlation_id)
        ->and($rows[0]->correlation_id)->not->toBe($rows[1]->correlation_id);
    expect($rows->toJson())->not->toContain('private.jpg', 'private GPS', 'private caption');
    foreach ($images as $image) {
        $this->assertSoftDeleted($image);
    }
});

it('omits audit events for rejected mutations and rolls records back with successful writes', function () {
    $this->actingAsAdmin();
    $image = Image::create(['title' => 'Available', 'filename' => 'available.jpg']);
    $this->deleteJson(route('admin.photos.deleteSelected'), ['slugs' => [$image->slug, 'missing']])
        ->assertUnprocessable()->assertJsonValidationErrors('slugs.1');
    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseEmpty('editorial_audits');

    DB::beginTransaction();
    try {
        $this->deleteJson(route('admin.photos.deleteSelected'), ['slugs' => [$image->slug]])->assertRedirect();
        $this->assertSoftDeleted($image);
        $this->assertDatabaseCount('editorial_audits', 1);
    } finally {
        DB::rollBack();
    }
    $this->assertNotSoftDeleted($image);
    $this->assertDatabaseEmpty('editorial_audits');
});

it('rolls back publication when the audit insert fails', function () {
    $this->actingAsAdmin()->withoutExceptionHandling();
    $post = BlogPost::factory()->create(['published_at' => null]);
    DB::connection()->beforeExecuting(function (string $query): void {
        if (str_starts_with(strtolower($query), 'insert into') && str_contains($query, 'editorial_audits')) {
            throw new RuntimeException('Synthetic audit storage failure');
        }
    });

    expect(fn () => $this->putJson(route('admin.blog-posts.update', $post), [
        'title' => $post->title, 'summary' => $post->summary, 'body' => $post->body,
        'published_at' => now()->subMinute()->format('Y-m-d H:i:s'),
    ]))->toThrow(RuntimeException::class, 'Synthetic audit storage failure');

    expect($post->refresh()->published_at)->toBeNull();
    $this->assertDatabaseEmpty('editorial_audits');
});

it('denies photo book deletion to readers and exposes no editorial audit endpoints', function () {
    $book = PhotoBook::create(['title' => 'Book', 'slug' => 'book', 'description' => 'Description']);
    $reader = User::factory()->withTwoFactor()->create(['permissions' => '10']);
    $this->actingAs($reader)->withSession(['auth.two_factor_user' => $reader->id]);
    $this->deleteJson(route('admin.photo-books.destroy', $book))->assertForbidden();
    $this->assertNotSoftDeleted($book);
    $this->assertDatabaseEmpty('editorial_audits');

    $this->actingAsAdmin();
    $this->deleteJson(route('admin.photo-books.destroy', $book))->assertRedirect();
    $id = DB::table('editorial_audits')->sole()->id;
    $this->getJson("/admin/editorial-audits/$id")->assertNotFound();
    $this->patchJson("/admin/editorial-audits/$id", ['event' => 'tampered'])->assertNotFound();
    $this->deleteJson("/admin/editorial-audits/$id")->assertNotFound();
    $this->assertDatabaseHas('editorial_audits', ['id' => $id, 'event' => 'deleted']);
});

it('prunes only expired editorial records across multiple batches', function () {
    $this->travelTo(now()->startOfMinute());
    config(['auditing.editorial_retention_days' => 30]);
    $entry = [
        'actor_id' => 42, 'event' => 'deleted', 'target_type' => 'page', 'target_id' => 7,
        'outcome' => 'success', 'correlation_id' => (string) Str::uuid(),
    ];

    foreach ([500, 500, 1] as $count) {
        DB::table('editorial_audits')->insert(array_fill(0, $count, [...$entry, 'created_at' => now()->subDays(30)->subSecond()]));
    }
    $boundary = DB::table('editorial_audits')->insertGetId([...$entry, 'created_at' => now()->subDays(30)]);
    DB::table('authentication_audits')->insert(['event' => 'logout', 'outcome' => 'success', 'created_at' => now()->subDays(100)]);
    DB::table('permission_audits')->insert([
        'user_id' => 42, 'operation' => 'suspend', 'previous' => '00', 'current' => '00',
        'images_revoked' => false, 'outcome' => 'success', 'created_at' => now()->subDays(100),
    ]);

    $this->artisan('audit:prune-editorial')->assertSuccessful();
    expect(DB::table('editorial_audits')->sole()->id)->toBe($boundary);
    $this->assertDatabaseCount('authentication_audits', 1);
    $this->assertDatabaseCount('permission_audits', 1);
});
