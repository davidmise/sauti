<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admin SPA routes - catch all admin routes and serve the Vue app
Route::get('/admin/{any?}', function () {
    return view('admin.index');
})->where('any', '.*');
