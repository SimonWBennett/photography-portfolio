<?php

use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\PhotoBookController;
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

Route::get('photos/{image}/edit', [ImageController::class, 'edit'])
    ->whereNumber('image')
    ->name('photos.edit');

Route::delete('photos/{image}', [ImageController::class, 'delete'])
    ->whereNumber('image')
    ->name('photos.delete');

Route::put('photos/{image}', [ImageController::class, 'update'])
    ->whereNumber('image')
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

Route::get('photo-books/{slug}/edit', [PhotoBookController::class, 'edit'])
    ->name('photo-books.edit');

Route::put('photo-books/{slug}', [PhotoBookController::class, 'update'])
    ->name('photo-books.update');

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

require __DIR__.'/settings.php';
