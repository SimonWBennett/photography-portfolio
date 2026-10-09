<?php

use App\Http\Controllers\Admin\ImageController;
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

// Route::get('settings', fn () => 'Settings')
//    ->name('settings')
//    ->setMetadata([
//        'key' => 'settings',
//        'label' => 'Settings',
//        'parent' => null,
//        'order' => 30,
//    ]);

require __DIR__.'/settings.php';
