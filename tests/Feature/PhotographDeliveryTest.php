<?php

use App\Actions\Images\ImageUploadAction;
use App\Actions\Users\UpdatePermissionsAction;
use App\Data\PermissionBitmap;
use App\Enums\ImageStatus;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\PhotoBook;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('photographs');
    config(['media-library.queue_connection_name' => 'sync']);
    $this->upload = app(ImageUploadAction::class);
    $this->image = $this->upload->stageImageFile(UploadedFile::fake()->image('lake.jpg', 240, 120), 'Lake')->fresh();
    $this->media = $this->image->getFirstMedia('images');
    $this->url = route('photographs.show', [$this->image->id, 'small']);
    $this->original = $this->media->getUrl();
    $this->preview = $this->media->getUrl('medium');
});

it('keeps masters and previews private and rechecks the same session after revocation', function () {
    expect($this->media->disk)->toBe('photographs');
    foreach (['', 'small'] as $name) {
        $path = $this->media->getPathRelativeToRoot($name);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('photographs')->assertExists($path);
        $this->get('/storage/'.$path)->assertForbidden();
    }
    $this->getJson($this->original)->assertUnauthorized();
    $this->getJson($this->preview)->assertUnauthorized();
    $this->get($this->url)->assertNotFound();

    $reader = User::factory()->withTwoFactor()->create(['permissions' => '40']);
    $manager = User::factory()->administrator()->withTwoFactor()->create();
    $this->post('/login', ['email' => $reader->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1']);
    $this->get($this->original)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
    $this->get($this->preview)->assertOk()->assertHeader('Content-Type', 'image/webp');
    app(UpdatePermissionsAction::class)->handle($manager, $reader, PermissionBitmap::fromHex('00'));
    auth()->forgetGuards();
    $this->get($this->original)->assertForbidden();
    $this->get($this->preview)->assertForbidden();
});

it('rejects inactive or incomplete sessions', function (string $state) {
    $user = User::factory()->administrator()->withTwoFactor()->create();
    if ($state === 'suspended') {
        $user->forceFill(['suspended' => true])->save();
    }
    if ($state === 'unverified') {
        $user->forceFill(['email_verified_at' => null])->save();
    }
    $this->actingAs($user)->withSession([
        'auth.two_factor_user' => $state === 'challenge' ? null : $user->id,
        'auth.session_version' => $state === 'revoked' ? 999 : 0,
    ])->getJson($this->original)->assertStatus($state === 'unverified' ? 403 : 401);
})->with(['suspended', 'unverified', 'challenge', 'revoked']);

it('checks membership including selected covers, every variant and withdrawal', function () {
    $book = PhotoBook::create(['title' => 'Lake', 'slug' => 'lake', 'description' => 'Test', 'cover_image_id' => $this->image->id]);
    $book->images()->attach($this->image);
    $this->get($this->url)->assertNotFound();
    $book->update(['published' => true]);
    foreach (array_keys($this->image::CONVERSIONS) as $name) {
        $this->get(route('photographs.show', [$this->image->id, $name]))->assertOk()
            ->assertHeader('Content-Type', 'image/webp')->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
    }
    $this->get(route('photographs.show', [$this->image->id, 'original']))->assertNotFound();
    $book->images()->detach();
    $this->get($this->url)->assertNotFound();
    $book->images()->attach($this->image);
    $book->update(['cover_image_id' => null]);
    $this->get($this->url)->assertOk();
    $book->delete();
    $this->get($this->url)->assertNotFound();
});

it('indexes actual Markdown images and follows publication time and shared references', function (string $type) {
    $body = "![View][lake]\n\n[lake]: $this->preview";
    $content = $type::factory()->create(['body' => $body, 'published_at' => null]);
    $this->get($this->url)->assertNotFound();
    $content->update(['published_at' => now()->addMinute()]);
    $this->get($this->url)->assertNotFound();
    $this->travel(1)->minute();
    $this->get($this->url)->assertOk();
    $content->update(['published_at' => null]);
    $this->get($this->url)->assertNotFound();
    $content->update(['published_at' => now()]);
    $other = Page::factory()->create(['body' => $body, 'published_at' => now()]);
    $content->delete();
    $this->get($this->url)->assertOk();
    $other->update(['body' => "[Link]($this->url)"]);
    $this->get($this->url)->assertNotFound();
    $other->update(['body' => $body]);
    $this->get($this->url)->assertOk();
    $this->image->delete();
    $this->get($this->url)->assertNotFound();
})->with([BlogPost::class, Page::class]);

it('fails closed for unsafe files, pending and failed replacement conversions', function () {
    $post = BlogPost::factory()->create(['body' => "![Lake]($this->preview)\n\n[Master]($this->original)", 'published_at' => now()]);
    $this->get($this->url)->assertOk();
    file_put_contents($this->media->getPath('small'), 'EXIF', FILE_APPEND);
    $this->get($this->url)->assertNotFound();
    Queue::fake();
    $image = $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg'), 'New', image: $this->image);
    Storage::disk('photographs')->assertMissing($this->media->getPathRelativeToRoot('small'));
    $this->get($this->url)->assertNotFound();
    $image->update(['status' => ImageStatus::FAILED]);
    $this->get($this->url)->assertNotFound();
    $this->withoutVite()->get(route('blog.show', $post))->assertOk()->assertSee('unavailable.svg')->assertDontSee('admin/photographs');
});

it('denies direct and indirect private image selection to a page-only editor', function () {
    $editor = User::factory()->withTwoFactor()->create(['permissions' => '0C00']);
    $this->actingAs($editor)->withSession(['auth.two_factor_user' => $editor->id]);
    $this->get($this->original)->assertForbidden();
    $this->get($this->preview)->assertForbidden();
    $this->postJson(route('admin.pages.store'), [
        'title' => 'Private selection', 'body' => "![View]($this->url)", 'published_at' => now()->toISOString(),
    ])->assertForbidden();
    $this->assertDatabaseEmpty('pages');
    $this->get($this->url)->assertNotFound();
});

it('keeps valid page references through a successful replacement and ignores unreachable pages', function () {
    $body = "![View]($this->preview)";
    $page = Page::factory()->create(['slug' => 'admin', 'body' => $body, 'published_at' => now()]);
    $this->get($this->url)->assertNotFound();
    $page->update(['slug' => 'photographs']);
    $this->get($this->url)->assertOk();
    $this->withoutVite()->get('/photographs')->assertOk();

    $image = $this->upload->stageImageFile(UploadedFile::fake()->image('new.jpg', 100, 125), 'Replaced', image: $this->image);
    $response = $this->get($this->url)->assertOk();
    expect($response->baseResponse->getFile()->getRealPath())->toBe(realpath($image->fresh()->getFirstMedia('images')->getPath('small')));
    Storage::disk('photographs')->assertMissing($this->media->getPathRelativeToRoot('small'));
    $page->delete();
    $this->get($this->url)->assertNotFound();
});

it('returns 404 to authorised readers for missing or unsafe private files', function (string $failure) {
    $this->actingAsAdmin();
    match ($failure) {
        'missing master' => Storage::disk('photographs')->delete($this->media->getPathRelativeToRoot()),
        'public master' => $this->media->update(['disk' => 'public']),
        'public conversions' => $this->media->update(['conversions_disk' => 'public']),
        'unconfirmed conversion' => $this->media->update(['generated_conversions' => []]),
        'truncated conversion' => Storage::disk('photographs')->put($this->media->getPathRelativeToRoot('medium'), 'RIFF'),
    };

    $this->get($failure === 'missing master' ? $this->original : $this->preview)->assertNotFound();
})->with(['missing master', 'public master', 'public conversions', 'unconfirmed conversion', 'truncated conversion']);

it('returns 403 and rolls back a page edit that adds a private image without permission', function () {
    $page = Page::factory()->create(['body' => 'Original']);
    $editor = User::factory()->withTwoFactor()->create(['permissions' => '0C00']);

    $this->actingAs($editor)->withSession(['auth.two_factor_user' => $editor->id])
        ->putJson(route('admin.pages.update', $page), ['title' => 'Changed', 'body' => "![Lake]($this->url)"])
        ->assertForbidden();

    expect($page->fresh()->body)->toBe('Original')->and($page->images()->count())->toBe(0);
});
