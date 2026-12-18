<?php

use App\Actions\Users\UpdatePermissionsAction;
use App\Data\PermissionBitmap;
use App\Enums\PermissionArea;
use App\Models\BlogPost;
use App\Models\Image;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PhotoBook;
use App\Models\User;
use App\Support\ImageChannel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function verifiedMember(string $hex = '00'): User
{
    $user = User::factory()->withTwoFactor()->create(['permissions' => $hex]);
    test()->actingAs($user)->withSession(['auth.two_factor_user' => $user->id]);

    return $user;
}

it('keeps members signed in outside admin and protects their settings', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->get('/admin')->assertRedirectToRoute('login');
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirectToRoute('home');
    $this->get('/admin')->assertForbidden();
    $this->get('/admin/settings/profile')->assertOk()->assertInertia(fn (Assert $p) => $p->missing('adminMenu')->where('auth.abilities.access-admin', false));
    $this->patchJson('/admin/settings/profile', [...$user->only('name', 'email'), 'permissions' => 'FFFF'])->assertInvalid('permissions');
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->permissions->hex())->toBe('00');
});

it('requires enrolment for ordinary accounts', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.setup');
    $this->get('/admin/settings/profile')->assertRedirectToRoute('two-factor.setup');
});

it('checks area access independently on each listing', function (string $uri, string $read, string $full) {
    verifiedMember();
    $this->get($uri)->assertForbidden();
    verifiedMember($read === '01' ? '04' : '01');
    $this->get($uri)->assertForbidden();
    verifiedMember($read);
    $this->get($uri)->assertOk();
    verifiedMember($full);
    $this->get($uri)->assertOk();
})->with([
    ['/admin/users', '01', '03'], ['/admin/photos', '40', 'C0'], ['/admin/photo-books', '10', '30'], ['/admin/blog-posts', '04', '0C'], ['/admin/pages', '0400', '0C00'], ['/admin/navigation', '0100', '0300'], ['/admin/permissions', '4000', 'C000'],
]);

it('forbids every editor and mutation for readers including bulk operations', function () {
    $user = verifiedMember('4555');
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $book = PhotoBook::create(['title' => 'Book', 'description' => 'Test', 'slug' => 'book']);
    $post = BlogPost::factory()->create();
    $item = MenuItem::factory()->create();
    $page = Page::factory()->create();
    $params = ['page' => $page->slug, 'image' => $image->slug, 'photoBook' => $book->slug, 'blogPost' => $post->slug, 'menuItem' => $item->id, 'user' => $user->id];
    foreach (app('router')->getRoutes() as $route) {
        if (! $route->named('admin.*') || str_contains($route->uri(), 'settings') || $route->named('admin.home', 'admin.*.index', 'admin.*.show', 'admin.navigation')) {
            continue;
        }
        $uri = route($route->getName(), array_intersect_key($params, array_flip($route->parameterNames())));
        $this->json($route->methods()[0], $uri, ['slugs' => [$image->slug]])->assertForbidden();
    }
    foreach ([$image, $book, $post, $page, $item, $user] as $model) {
        $this->assertModelExists($model);
    }
    $this->assertDatabaseEmpty('permission_audits');
});

it('filters cached links per request and refreshes partial props after revocation', function () {
    $this->artisan('app:build-admin-menu')->assertSuccessful();
    $viewer = verifiedMember('C1');
    $this->get('/admin')->assertInertia(fn (Assert $p) => $p->has('adminMenu', 3)->where('adminMenu.1.children.0.key', 'photos.upload')->where('adminMenu.2.key', 'users'));
    $manager = verifiedMember('C3FF');
    $this->put(route('admin.permissions.update', $viewer), ['permissions' => PermissionBitmap::fromHex('40')->assignments()])->assertRedirect();
    $this->assertDatabaseHas('permission_audits', ['actor_id' => $manager->id, 'user_id' => $viewer->id, 'previous' => 'C1', 'current' => '40', 'outcome' => 'success']);
    $this->actingAs($viewer->fresh())->withSession(['auth.two_factor_user' => $viewer->id]);
    $this->get('/admin/photos/upload')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin')->assertInertia(fn (Assert $p) => $p->has('adminMenu', 2)->where('adminMenu.1.children', [])->where('auth.abilities', fn ($abilities) => ! $abilities['images.manage'] && $abilities['images.read'])
        ->reloadOnly('name', fn (Assert $partial) => $partial->has('adminMenu', 2)->where('auth.abilities', fn ($abilities) => ! $abilities['images.manage'])));
});

it('prevents indirect account takeover and injected grants', function () {
    $actor = verifiedMember('03');
    $protected = User::factory()->administrator()->create();
    $user = User::factory()->create();
    $this->getJson(route('admin.users.show', $protected))->assertOk()->assertJsonMissingPath('data.permissions')->assertJsonMissingPath('data.password');
    $this->patchJson(route('admin.users.update', $protected), ['name' => 'Other'])->assertForbidden();
    $this->patchJson(route('admin.users.update', $user), ['email' => 'other@example.com', 'password' => 'password', 'permissions' => 'FF'])->assertInvalid(['email', 'password', 'permissions']);
    $this->patch(route('admin.users.update', $user), ['name' => 'Member'])->assertRedirect();
    expect($user->fresh()->name)->toBe('Member');
    $this->putJson(route('admin.permissions.update', $user), ['permissions' => PermissionBitmap::administrator()->assignments()])->assertForbidden();
    $this->postJson(route('admin.users.store'), ['name' => 'Member', 'email' => 'user@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'permissions' => 'FF'])->assertInvalid('permissions');
    $user->fill(['permissions' => 'FF']);
    expect($user->permissions->hex())->toBe('00')->and($actor->toArray())->not->toHaveKey('permissions');
});

it('limits delegation to both the current and desired scope', function () {
    $manager = verifiedMember('C040');
    $protected = User::factory()->administrator()->create();
    $user = User::factory()->create();
    $this->getJson(route('admin.users.show', $user))->assertForbidden();
    $this->getJson(route('admin.permissions.show', $protected))->assertOk()->assertJsonPath('data.editable', false)->assertJsonMissingPath('data.email');
    $this->putJson(route('admin.permissions.update', $protected), ['permissions' => PermissionBitmap::fromHex('00')->assignments()])->assertForbidden();
    $this->putJson(route('admin.permissions.update', $user), ['permissions' => PermissionBitmap::fromHex('C0')->assignments()])->assertForbidden();
    $this->putJson(route('admin.permissions.update', $manager), ['permissions' => PermissionBitmap::administrator()->assignments()])->assertForbidden();
    $this->put(route('admin.permissions.update', $user), ['permissions' => PermissionBitmap::fromHex('40')->assignments()])->assertRedirect();
    $this->getJson(route('admin.permissions.show', $user))->assertJsonPath('data.permissions.images', 'read')->assertJsonPath('data.permissions.pages', 'none')->assertJsonMissingPath('data.permissions.site-configuration');
    $this->assertDatabaseCount('permission_audits', 1);
});

it('rejects malformed incomplete or inactive assignments', function () {
    verifiedMember('C3FF');
    $user = User::factory()->create();
    $none = PermissionBitmap::fromHex('00')->assignments();
    foreach (['FFFF', ['images' => 'read'], [...$none, 'site-configuration' => 'full'], [...$none, 'unknown' => 'none'], [...$none, 'images' => 2], [...$none, 'users' => 'FULL']] as $bad) {
        $this->putJson(route('admin.permissions.update', $user), ['permissions' => $bad])->assertUnprocessable();
    }
    $this->assertDatabaseEmpty('permission_audits');
});

it('rechecks locked actors on competing demotions and prevents self deletion', function () {
    $first = verifiedMember('CFFF');
    $second = User::factory()->administrator()->withTwoFactor()->create();
    $action = app(UpdatePermissionsAction::class);
    $none = PermissionBitmap::fromHex('00');
    $action->handle($first, $second, $none);
    expect(fn () => $action->handle($second, $first, $none))->toThrow(AuthorizationException::class);
    $this->deleteJson(route('admin.profile.destroy'), ['password' => 'password'])->assertForbidden();
    $this->putJson(route('admin.permissions.update', $first), ['permissions' => $none->assignments()])->assertForbidden();
    expect($first->fresh()->can('permissions.manage'))->toBeTrue();
    expect(ImageChannel::name())->not->toBe('admin.images');
});

it('provisions only the confirmed account and records recovery', function () {
    $user = User::factory()->create();
    $this->artisan('app:provision-admin', ['id' => $user->id])->expectsConfirmation("Grant all permissions to #{$user->id} ({$user->email})?", 'yes')->assertSuccessful();
    expect($user->fresh()->permissions->hex())->toBe('CFFF');
    $this->assertDatabaseHas('permission_audits', ['operation' => 'provision', 'user_id' => $user->id]);
});

it('refreshes every active permission for the configured administrator on deployment', function () {
    $admin = User::factory()->create(['permissions' => 'C001']);
    $other = User::factory()->create();
    config(['site-settings.initialAdminUser' => (string) $admin->id, 'site-settings.initialAdminId' => $other->id]);

    $this->artisan('app:provision-admin --force')->assertSuccessful();
    $this->artisan('app:provision-admin --force')->assertSuccessful();

    $admin->refresh();
    foreach (PermissionArea::active() as $area) {
        expect($admin->hasFullAccess($area))->toBeTrue();
    }
    expect($other->fresh()->hasAnyAdminAccess())->toBeFalse();
    $this->assertDatabaseCount('permission_audits', 1);
});

it('supports the migration setting and prioritises explicit IDs', function () {
    $admin = User::factory()->create();
    $other = User::factory()->create();
    config(['site-settings.initialAdminUser' => null, 'site-settings.initialAdminId' => $admin->id]);

    $this->artisan('app:provision-admin')
        ->expectsConfirmation("Grant all permissions to #{$admin->id} ({$admin->email})?", 'yes')
        ->assertSuccessful();
    config(['site-settings.initialAdminUser' => $admin->id]);
    $this->artisan('app:provision-admin', ['id' => $other->id, '--force' => true])->assertSuccessful();

    expect($admin->fresh()->can('permissions.manage'))->toBeTrue()
        ->and($other->fresh()->can('permissions.manage'))->toBeTrue();
});

it('fails without a valid provisioning target', function (mixed $id) {
    User::factory()->create();
    config(['site-settings.initialAdminUser' => $id, 'site-settings.initialAdminId' => null]);
    $this->artisan('app:provision-admin --force')->assertFailed();
    $this->assertDatabaseEmpty('permission_audits');
})->with([null, true, 'invalid', '0', '999999']);

it('requires an explicit existing account before upgrading and grants only that account', function () {
    $member = User::factory()->create();
    $admin = User::factory()->create();
    $migration = require database_path('migrations/2026_12_16_132656_add_permissions_to_users_table.php');
    $migration->down();
    config(['site-settings.initialAdminId' => null]);
    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'INITIAL_ADMIN_ID');
    config(['site-settings.initialAdminId' => $admin->id]);
    $migration->up();
    expect($admin->fresh()->permissions->hex())->toBe('C3FF')
        ->and($member->fresh()->permissions->hex())->toBe('00');
    $this->assertDatabaseHas('permission_audits', ['user_id' => $admin->id, 'operation' => 'migration']);
});

it('aborts the migration without auditing a grant if the administrator update affects no rows', function () {
    $admin = User::factory()->create();
    $migration = require database_path('migrations/2026_12_16_132656_add_permissions_to_users_table.php');
    $migration->down();
    config(['site-settings.initialAdminId' => $admin->id]);
    DB::statement('CREATE TRIGGER skip_grant BEFORE UPDATE ON users BEGIN SELECT RAISE(IGNORE); END');

    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'Initial administrator no longer exists.');

    expect($admin->fresh()->permissions->hex())->toBe('00');
    $this->assertDatabaseEmpty('permission_audits');
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('keeps the library selector private from other editors', function () {
    verifiedMember('3C');
    $this->get('/admin/photo-books/create')->assertInertia(fn (Assert $p) => $p->where('images', null));
    $this->get('/admin/blog-posts/create')->assertInertia(fn (Assert $p) => $p->reloadOnly('images', fn (Assert $partial) => $partial->where('images', null)));
    $this->postJson('/admin/photo-books', ['image_slugs' => ['private']])->assertForbidden();
    $this->assertDatabaseEmpty('photo_books');
});

it('enforces revocation on a subsequent request with the same login session', function () {
    $viewer = User::factory()->withTwoFactor()->create(['permissions' => '40']);
    $manager = User::factory()->administrator()->withTwoFactor()->create();
    $this->post('/login', ['email' => $viewer->email, 'password' => 'password'])->assertRedirectToRoute('two-factor.login');
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirectToRoute('admin.home');
    $this->get('/admin/photos')->assertOk();
    app(UpdatePermissionsAction::class)->handle($manager, $viewer, PermissionBitmap::fromHex('00'));
    auth()->forgetGuards();
    $this->get('/admin/photos')->assertForbidden()->assertSessionHas('auth.two_factor_user', $viewer->id);
    $this->assertAuthenticatedAs($viewer);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('auth.abilities.access-admin', false));
});

it('allows members to delete their own profile and retires their image channel', function () {
    $user = verifiedMember('40');
    $this->delete(route('admin.profile.destroy'), ['password' => 'password'])->assertRedirect('/');
    $this->assertGuest();
    $this->assertModelMissing($user);
    $this->assertDatabaseHas('permission_audits', ['actor_id' => $user->id, 'user_id' => $user->id, 'images_revoked' => true, 'operation' => 'delete']);
});

it('rolls back assignment if the security record cannot be written', function () {
    $manager = verifiedMember('C3FF');
    $target = User::factory()->create();
    DB::statement("CREATE TRIGGER deny_audit BEFORE INSERT ON permission_audits BEGIN SELECT RAISE(ABORT,'audit unavailable'); END");
    expect(fn () => app(UpdatePermissionsAction::class)->handle($manager, $target, PermissionBitmap::fromHex('40')))->toThrow(QueryException::class, 'audit unavailable');
    expect($target->fresh()->permissions->hex())->toBe('00');
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'SQLite trigger syntax');

it('leaves permissions unchanged when provisioning is declined', function () {
    $user = User::factory()->create(['permissions' => '40']);

    $this->artisan('app:provision-admin', ['id' => $user->id])
        ->expectsConfirmation("Grant all permissions to #{$user->id} ({$user->email})?", 'no')
        ->assertFailed();

    expect($user->fresh()->permissions->hex())->toBe('40');
    $this->assertDatabaseEmpty('permission_audits');
});

it('lets a book editor without image access rename a book without losing its hidden cover', function () {
    verifiedMember('30');
    $cover = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $book = PhotoBook::create(['title' => 'Book', 'description' => 'Views', 'slug' => 'book', 'cover_image_id' => $cover->id]);
    $book->images()->attach($cover);
    $cover->delete();

    $this->putJson(route('admin.photo-books.update', $book->slug), [
        'title' => 'Winter', 'description' => 'Views', 'image_slugs' => [], 'cover_image_slug' => null,
    ])->assertRedirectToRoute('admin.photo-books.index');

    expect($book->refresh()->title)->toBe('Winter')->and($book->cover_image_id)->toBe($cover->id);
    $this->assertSoftDeleted($cover);
    $this->assertDatabaseHas('image_photo_book', ['photo_book_id' => $book->id, 'image_id' => $cover->id]);
});

it('returns 403 when a book editor without image access changes the selection or cover', function (bool $changeCover) {
    verifiedMember('30');
    $image = Image::create(['title' => 'Lake', 'filename' => 'lake.jpg']);
    $book = PhotoBook::create(['title' => 'Book', 'description' => 'Views', 'slug' => 'book', 'cover_image_id' => $image->id]);
    $book->images()->attach($image);

    $this->putJson(route('admin.photo-books.update', $book->slug), [
        'title' => 'Changed', 'description' => 'Views',
        'image_slugs' => $changeCover ? [$image->slug] : [],
        'cover_image_slug' => null,
    ])->assertForbidden();

    expect($book->refresh()->title)->toBe('Book')->and($book->cover_image_id)->toBe($image->id)
        ->and($book->images()->sole()->id)->toBe($image->id);
})->with(['remove cover' => true, 'remove selection' => false]);
