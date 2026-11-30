<?php

use App\Http\Controllers\Settings\HouseholdController;
use App\Http\Controllers\Settings\HouseholdMemberController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/household', [HouseholdController::class, 'edit'])->name('household.edit');
    Route::patch('settings/household', [HouseholdController::class, 'update'])->name('household.update');
    Route::delete('settings/household/{household}', [HouseholdController::class, 'destroy'])->name('household.destroy');
    Route::post('settings/household/members', [HouseholdMemberController::class, 'store'])->name('household.members.store');
    Route::delete('settings/household/members/{member}', [HouseholdMemberController::class, 'destroy'])->name('household.members.destroy');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
