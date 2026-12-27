<?php

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\Auth\NewPasswordController;
use App\Http\Controllers\Admin\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('password.definitive')
        ->name('password.update');

    Route::get('nova-senha', [NewPasswordController::class, 'edit'])->name('password.new');
    Route::put('nova-senha', [NewPasswordController::class, 'update'])->name('password.define');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
