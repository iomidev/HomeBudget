<?php

use App\Http\Controllers\CategoryArchiveController;
use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::post('categories/{category}/archive', [CategoryArchiveController::class, 'store'])->name('categories.archive');
    Route::delete('categories/{category}/archive', [CategoryArchiveController::class, 'destroy'])->name('categories.unarchive');
});

require __DIR__.'/settings.php';
