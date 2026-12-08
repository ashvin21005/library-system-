<?php

use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::view('/', 'home')->name('home');

Route::get('/login', [SessionController::class, 'create'])
    ->middleware('active')
    ->name('login');
Route::post('/login', [SessionController::class, 'store'])
    ->middleware('active')
    ->name('login.store');

Route::middleware(['auth', 'active', 'password.changed'])->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.change.edit');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])->name('password.change.update');

    Route::get('/dashboard', static fn (): View => view('dashboard.index'))
        ->middleware('role:admin,staff')
        ->name('dashboard');

    Route::get('/portal', static fn (): View => view('portal.index'))
        ->middleware('role:borrower')
        ->name('portal');
});
