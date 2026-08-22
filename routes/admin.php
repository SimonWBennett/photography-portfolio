<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'admin/home')->name('home');

Route::get('/', fn () => 'Dashboard')
    ->name('dashboard')
    ->setMetadata([
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'parent' => null,
        'order' => 10,
    ]);

Route::get('photos', fn () => 'Photos')
    ->name('photos.index')
    ->setMetadata([
        'key' => 'photos',
        'label' => 'Photos',
        'parent' => null,
        'order' => 20,
    ]);

Route::get('photos/upload', fn () => 'Upload photos')
    ->name('photos.upload')
    ->setMetadata([
        'key' => 'photos.upload',
        'label' => 'Upload',
        'parent' => 'photos',
        'order' => 10,
    ]);

Route::get('settings', fn () => 'Settings')
    ->name('settings')
    ->setMetadata( [
        'key' => 'settings',
        'label' => 'Settings',
        'parent' => null,
        'order' => 30,
    ]);

require __DIR__.'/settings.php';
