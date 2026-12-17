<?php

use App\Http\Controllers\BlogPostController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PhotoBookController;
use App\Http\Controllers\PhotographController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Middleware\RequireTwoFactorAuthentication;
use App\Models\Image;
use App\Support\PageSlugs;
use Illuminate\Support\Facades\Route;

Route::get('photographs/{image:id}/{variant}', [PhotographController::class, 'show'])
    ->whereNumber('image')
    ->whereIn('variant', array_keys(Image::CONVERSIONS))
    ->name('photographs.show');

Route::inertia('/', 'home')->name('home');

Route::get('/blog', [BlogPostController::class, 'index'])
    ->name('blog.index');

Route::get('/blog/{blogPost:slug}', [BlogPostController::class, 'show'])
    ->name('blog.show');

Route::get('/photo-books', [PhotoBookController::class, 'index'])
    ->name('photo-books.index');

Route::get('/photo-book/{photoBook:slug}', [PhotoBookController::class, 'show'])
    ->name('photo-books.show');

Route::get('/two-factor-setup', [SecurityController::class, 'setup'])
    ->middleware(['auth', 'verified', RequireTwoFactorAuthentication::class, 'password.confirm'])
    ->name('two-factor.setup');

Route::fallback([PageController::class, 'show'])
    ->where('fallbackPlaceholder', PageSlugs::PATTERN)
    ->name('pages.show');
