<?php

use App\Http\Controllers\PhotoBookController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home')->name('home');

Route::get('/photo-books', [PhotoBookController::class, 'index'])
    ->name('photo-books.index');

Route::get('/photo-book/{photoBook:slug}', [PhotoBookController::class, 'show'])
    ->name('photo-books.show');
