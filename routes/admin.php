<?php

use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\PhotoBookController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'admin/home')
    ->name('home')
    ->setMetadata([
        'key' => 'home',
        'label' => 'Dashboard',
        'parent' => null,
        'order' => 10,
    ]);

Route::get('photos', [ImageController::class, 'index'])
    ->name('photos.index')
    ->setMetadata([
        'key' => 'photos',
        'label' => 'Photos',
        'parent' => null,
        'order' => 20,
    ]);

Route::get('photos/upload', [ImageController::class, 'create'])
    ->name('photos.upload')
    ->setMetadata([
        'key' => 'photos.upload',
        'label' => 'Upload',
        'parent' => 'photos',
        'order' => 10,
    ]);

Route::post('photos', [ImageController::class, 'store'])
    ->name('photos.store');

Route::delete('photos', [ImageController::class, 'deleteSelected'])
    ->name('photos.deleteSelected');

Route::get('photos/{image:slug}/edit', [ImageController::class, 'edit'])
    ->name('photos.edit');

Route::delete('photos/{image:slug}', [ImageController::class, 'delete'])
    ->name('photos.delete');

Route::put('photos/{image:slug}', [ImageController::class, 'update'])
    ->name('photos.update');

Route::get('photo-books', [PhotoBookController::class, 'index'])
    ->name('photo-books.index')
    ->setMetadata([
        'key' => 'photo-books',
        'label' => 'Photo Books',
        'parent' => null,
        'order' => 25,
    ]);

Route::get('photo-books/create', [PhotoBookController::class, 'create'])
    ->name('photo-books.create')
    ->setMetadata([
        'key' => 'photo-books.create',
        'label' => 'Create',
        'parent' => 'photo-books',
        'order' => 10,
    ]);

Route::post('photo-books', [PhotoBookController::class, 'store'])
    ->name('photo-books.store');

Route::get('photo-books/{photoBook:slug}/edit', [PhotoBookController::class, 'edit'])
    ->name('photo-books.edit');

Route::put('photo-books/{photoBook:slug}', [PhotoBookController::class, 'update'])
    ->name('photo-books.update');

Route::get('blog-posts', [BlogPostController::class, 'index'])
    ->name('blog-posts.index')
    ->setMetadata([
        'key' => 'blog-posts',
        'label' => 'Blog Posts',
        'parent' => null,
        'order' => 27,
    ]);

Route::get('blog-posts/create', [BlogPostController::class, 'create'])
    ->name('blog-posts.create')
    ->setMetadata([
        'key' => 'blog-posts.create',
        'label' => 'Create',
        'parent' => 'blog-posts',
        'order' => 37,
    ]);

Route::post('blog-posts', [BlogPostController::class, 'store'])
    ->name('blog-posts.store');

Route::get('blog-posts/{blogPost:slug}/edit', [BlogPostController::class, 'edit'])
    ->name('blog-posts.edit');

Route::put('blog-posts/{blogPost:slug}', [BlogPostController::class, 'update'])
    ->name('blog-posts.update');

Route::delete('blog-posts/{blogPost:slug}', [BlogPostController::class, 'destroy'])
    ->name('blog-posts.destroy');

Route::get('navigation', [NavigationController::class, 'index'])
    ->name('navigation')
    ->setMetadata([
        'key' => 'navigation',
        'label' => 'Navigation',
        'parent' => null,
        'order' => 30,
    ]);

Route::post('navigation', [NavigationController::class, 'create'])
    ->name('navigation.create');

Route::patch('navigation/order', [NavigationController::class, 'reorder'])
    ->name('navigation.reorder');

Route::patch('navigation/{menuItem}/status', [NavigationController::class, 'updateStatus'])
    ->whereNumber('menuItem')
    ->name('navigation.updateStatus');

Route::patch('navigation/{menuItem}', [NavigationController::class, 'update'])
    ->whereNumber('menuItem')
    ->name('navigation.update');

Route::delete('navigation/{menuItem}', [NavigationController::class, 'destroy'])
    ->whereNumber('menuItem')
    ->name('navigation.destroy');

Route::get('users/create', [UserController::class, 'create'])
    ->name('users.create')
    ->setMetadata([
        'key' => 'users.create',
        'label' => 'Add user',
        'parent' => null,
        'order' => 40,
    ]);

Route::post('users', [UserController::class, 'store'])
    ->name('users.store');

require __DIR__.'/settings.php';
