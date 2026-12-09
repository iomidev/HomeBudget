<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\BudgetReportController;
use App\Http\Controllers\CategoryArchiveController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionFlagController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::post('categories/{category}/archive', [CategoryArchiveController::class, 'store'])->name('categories.archive');
    Route::delete('categories/{category}/archive', [CategoryArchiveController::class, 'destroy'])->name('categories.unarchive');

    Route::resource('transactions', TransactionController::class)->except('show');
    Route::post('transactions/{transaction}/flag', [TransactionFlagController::class, 'store'])->name('transactions.flag');
    Route::delete('transactions/{transaction}/flag', [TransactionFlagController::class, 'destroy'])->name('transactions.unflag');

    Route::resource('transfers', TransferController::class)->except('show');

    Route::get('budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::put('budgets', [BudgetController::class, 'update'])->name('budgets.update');
    Route::post('budgets/copy', [BudgetController::class, 'copy'])->name('budgets.copy');
    Route::get('budgets/report', BudgetReportController::class)->name('budgets.report');

    Route::resource('appointments', AppointmentController::class)->except('show');
});

require __DIR__.'/settings.php';
