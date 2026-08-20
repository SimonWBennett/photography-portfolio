<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'admin/home')->name('home');

require __DIR__.'/settings.php';
