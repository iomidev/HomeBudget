<?php

use App\Http\Controllers\CategoryArchiveController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionFlagController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::post('categories/{category}/archive', [CategoryArchiveController::class, 'store'])->name('categories.archive');
    Route::delete('categories/{category}/archive', [CategoryArchiveController::class, 'destroy'])->name('categories.unarchive');

    Route::resource('transactions', TransactionController::class)->except('show');
    Route::post('transactions/{transaction}/flag', [TransactionFlagController::class, 'store'])->name('transactions.flag');
    Route::delete('transactions/{transaction}/flag', [TransactionFlagController::class, 'destroy'])->name('transactions.unflag');
});

require __DIR__.'/settings.php';
