<?php

use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Inventory\BookController;
use App\Http\Controllers\Inventory\BookCopyController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\ShelfController;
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

    Route::prefix('inventory')
        ->name('inventory.')
        ->middleware('role:admin,staff')
        ->group(function (): void {
            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::resource('shelves', ShelfController::class)->except(['show']);
            Route::resource('books', BookController::class);
            Route::patch('books/{book}/archive', [BookController::class, 'archive'])
                ->name('books.archive');
            Route::get('books/{book}/copies', [BookCopyController::class, 'index'])
                ->scopeBindings()
                ->name('books.copies.index');
            Route::get('books/{book}/copies/create', [BookCopyController::class, 'create'])
                ->scopeBindings()
                ->name('books.copies.create');
            Route::post('books/{book}/copies', [BookCopyController::class, 'store'])
                ->scopeBindings()
                ->name('books.copies.store');
            Route::get('books/{book}/copies/{copy}/edit', [BookCopyController::class, 'edit'])
                ->scopeBindings()
                ->name('books.copies.edit');
            Route::match(['PUT', 'PATCH'], 'books/{book}/copies/{copy}', [BookCopyController::class, 'update'])
                ->scopeBindings()
                ->name('books.copies.update');
            Route::delete('books/{book}/copies/{copy}', [BookCopyController::class, 'destroy'])
                ->scopeBindings()
                ->name('books.copies.destroy');
        });
});
