<?php

use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PhotoBookController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PhotographController;
use App\Models\Image;
use App\Models\Page;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

Route::get('photographs/{image:id}/{variant}', [PhotographController::class, 'preview'])
    ->whereNumber('image')
    ->whereIn('variant', ['original', ...array_keys(Image::CONVERSIONS)])
    ->can('images.read')
    ->name('photographs.show');

/** @param array{key:string,label:string,parent:?string,order:int,ability:string} $metadata */
$menu = static function (RouteDefinition $route, array $metadata): void {
    $route->setMetadata($metadata)->can($metadata['ability']);
};

$menu(
    Route::inertia('/', 'admin/home')
        ->name('home'),
    [
        'ability' => 'access-admin',
        'key' => 'home',
        'label' => 'Dashboard',
        'parent' => null,
        'order' => 10,
    ],
);

$menu(
    Route::get('photos', [ImageController::class, 'index'])
        ->name('photos.index'),
    [
        'ability' => 'images.read',
        'key' => 'photos',
        'label' => 'Photos',
        'parent' => null,
        'order' => 20,
    ],
);

$menu(
    Route::get('photos/upload', [ImageController::class, 'create'])
        ->name('photos.upload'),
    [
        'ability' => 'images.manage',
        'key' => 'photos.upload',
        'label' => 'Upload',
        'parent' => 'photos',
        'order' => 10,
    ],
);

Route::post('photos', [ImageController::class, 'store'])
    ->can('images.manage')
    ->name('photos.store');

Route::delete('photos', [ImageController::class, 'deleteSelected'])
    ->can('images.manage')
    ->name('photos.deleteSelected');

Route::get('photos/{image:slug}/edit', [ImageController::class, 'edit'])
    ->can('images.manage')
    ->name('photos.edit');

Route::delete('photos/{image:slug}', [ImageController::class, 'delete'])
    ->can('images.manage')
    ->name('photos.delete');

Route::put('photos/{image:slug}', [ImageController::class, 'update'])
    ->can('images.manage')
    ->name('photos.update');

$menu(
    Route::get('photo-books', [PhotoBookController::class, 'index'])
        ->name('photo-books.index'),
    [
        'ability' => 'photo-books.read',
        'key' => 'photo-books',
        'label' => 'Photo Books',
        'parent' => null,
        'order' => 25,
    ],
);

$menu(
    Route::get('photo-books/create', [PhotoBookController::class, 'create'])
        ->name('photo-books.create'),
    [
        'ability' => 'photo-books.manage',
        'key' => 'photo-books.create',
        'label' => 'Create',
        'parent' => 'photo-books',
        'order' => 10,
    ],
);

Route::post('photo-books', [PhotoBookController::class, 'store'])
    ->can('photo-books.manage')
    ->name('photo-books.store');

Route::get('photo-books/{photoBook:slug}/edit', [PhotoBookController::class, 'edit'])
    ->can('photo-books.manage')
    ->name('photo-books.edit');

Route::put('photo-books/{photoBook:slug}', [PhotoBookController::class, 'update'])
    ->can('photo-books.manage')
    ->name('photo-books.update');

Route::delete('photo-books/{photoBook:slug}', [PhotoBookController::class, 'destroy'])
    ->can('photo-books.manage')
    ->name('photo-books.destroy');

$menu(
    Route::get('blog-posts', [BlogPostController::class, 'index'])
        ->name('blog-posts.index'),
    [
        'ability' => 'blog-posts.read',
        'key' => 'blog-posts',
        'label' => 'Blog Posts',
        'parent' => null,
        'order' => 27,
    ],
);

$menu(
    Route::get('blog-posts/create', [BlogPostController::class, 'create'])
        ->name('blog-posts.create'),
    [
        'ability' => 'blog-posts.manage',
        'key' => 'blog-posts.create',
        'label' => 'Create',
        'parent' => 'blog-posts',
        'order' => 37,
    ],
);

Route::post('blog-posts', [BlogPostController::class, 'store'])
    ->can('blog-posts.manage')
    ->name('blog-posts.store');

Route::get('blog-posts/{blogPost:slug}', [BlogPostController::class, 'show'])
    ->can('blog-posts.read')
    ->name('blog-posts.show');

Route::get('blog-posts/{blogPost:slug}/edit', [BlogPostController::class, 'edit'])
    ->can('blog-posts.manage')
    ->name('blog-posts.edit');

Route::put('blog-posts/{blogPost:slug}', [BlogPostController::class, 'update'])
    ->can('blog-posts.manage')
    ->name('blog-posts.update');

Route::delete('blog-posts/{blogPost:slug}', [BlogPostController::class, 'destroy'])
    ->can('blog-posts.manage')
    ->name('blog-posts.destroy');

$menu(
    Route::get('pages', [PageController::class, 'index'])
        ->name('pages.index'),
    [
        'ability' => 'pages.read',
        'key' => 'pages',
        'label' => 'Pages',
        'parent' => null,
        'order' => 28,
    ],
);

$menu(
    Route::get('pages/create', [PageController::class, 'create'])
        ->name('pages.create'),
    [
        'ability' => 'pages.manage',
        'key' => 'pages.create',
        'label' => 'Create',
        'parent' => 'pages',
        'order' => 37,
    ],
);

Route::post('pages', [PageController::class, 'store'])
    ->can('create', Page::class)
    ->name('pages.store');

Route::get('pages/{page:slug}', [PageController::class, 'show'])
    ->can('view', 'page')
    ->name('pages.show');

Route::get('pages/{page:slug}/edit', [PageController::class, 'edit'])
    ->can('update', 'page')
    ->name('pages.edit');

Route::put('pages/{page:slug}', [PageController::class, 'update'])
    ->can('update', 'page')
    ->name('pages.update');

Route::delete('pages/{page:slug}', [PageController::class, 'destroy'])
    ->can('delete', 'page')
    ->name('pages.destroy');

$menu(
    Route::get('navigation', [NavigationController::class, 'index'])
        ->name('navigation'),
    [
        'ability' => 'navigation.read',
        'key' => 'navigation',
        'label' => 'Navigation',
        'parent' => null,
        'order' => 30,
    ],
);

Route::post('navigation', [NavigationController::class, 'create'])
    ->can('navigation.manage')
    ->name('navigation.create');

Route::patch('navigation/order', [NavigationController::class, 'reorder'])
    ->can('navigation.manage')
    ->name('navigation.reorder');

Route::patch('navigation/{menuItem}/status', [NavigationController::class, 'updateStatus'])
    ->whereNumber('menuItem')
    ->can('navigation.manage')
    ->name('navigation.updateStatus');

Route::patch('navigation/{menuItem}', [NavigationController::class, 'update'])
    ->whereNumber('menuItem')
    ->can('navigation.manage')
    ->name('navigation.update');

Route::delete('navigation/{menuItem}', [NavigationController::class, 'destroy'])
    ->whereNumber('menuItem')
    ->can('navigation.manage')
    ->name('navigation.destroy');

$menu(
    Route::get('users/create', [UserController::class, 'create'])
        ->name('users.create'),
    [
        'ability' => 'users.manage',
        'key' => 'users.create',
        'label' => 'Add user',
        'parent' => null,
        'order' => 40,
    ],
);

Route::post('users', [UserController::class, 'store'])
    ->can('users.manage')
    ->name('users.store');

$menu(
    Route::get('users', [UserController::class, 'index'])
        ->name('users.index'),
    [
        'ability' => 'users.read',
        'key' => 'users', 'label' => 'Users', 'parent' => null, 'order' => 38,
    ],
);
Route::get('users/{user}', [UserController::class, 'show'])->can('users.read')
    ->name('users.show');
Route::patch('users/{user}', [UserController::class, 'update'])->can('users.manage')
    ->name('users.update');

Route::delete('users/{user}/sessions', [UserController::class, 'revokeSessions'])
    ->can('users.manage')
    ->can('revokeSessions', 'user')
    ->middleware(['password.confirm:password.confirm,300', 'throttle:6,1'])
    ->name('users.sessions.destroy');

Route::patch('users/{user}/suspend', [UserController::class, 'suspend'])
    ->can('users.manage')
    ->can('changeSuspension', 'user')
    ->name('users.suspend');

Route::patch('users/{user}/reactivate', [UserController::class, 'reactivate'])
    ->can('users.manage')
    ->can('changeSuspension', 'user')
    ->name('users.reactivate');

$menu(
    Route::get('permissions', [PermissionController::class, 'index'])
        ->name('permissions.index'),
    [
        'ability' => 'permissions.read',
        'key' => 'permissions', 'label' => 'Permissions', 'parent' => null, 'order' => 45,
    ],
);
Route::get('permissions/{user}', [PermissionController::class, 'show'])->can('permissions.read')
    ->name('permissions.show');
Route::put('permissions/{user}', [PermissionController::class, 'update'])->can('permissions.manage')
    ->name('permissions.update');
