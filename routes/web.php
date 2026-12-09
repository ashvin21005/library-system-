<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Circulation\BorrowerController;
use App\Http\Controllers\Circulation\CirculationDeskController;
use App\Http\Controllers\Circulation\LoanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inventory\BookController;
use App\Http\Controllers\Inventory\BookCopyController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\ShelfController;
use App\Http\Controllers\Portal\LoanController as PortalLoanController;
use App\Http\Controllers\Public\AnnouncementController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InquiryController;
use App\Http\Controllers\Public\PageController;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', HomeController::class)->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{book}', [CatalogController::class, 'show'])
    ->whereNumber('book')
    ->name('catalog.show');
Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/announcements/{announcement:slug}', [AnnouncementController::class, 'show'])
    ->name('announcements.show');
Route::get('/events', [AnnouncementController::class, 'events'])->name('events.index');
Route::get('/events/{announcement:slug}', [AnnouncementController::class, 'showEvent'])
    ->name('events.show');
Route::get('/rules', [PageController::class, 'rules'])->name('rules');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [InquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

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

    Route::get('/dashboard', DashboardController::class)
        ->middleware('role:admin,staff')
        ->name('dashboard');

    Route::get('/portal', static fn (): View => view('portal.index'))
        ->middleware('role:borrower')
        ->name('portal');
    Route::get('/portal/loans', [PortalLoanController::class, 'index'])
        ->middleware('role:borrower')
        ->name('portal.loans.index');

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

    Route::middleware('role:admin,staff')->group(function (): void {
        Route::resource('borrowers', BorrowerController::class)->except(['destroy']);
        Route::patch('borrowers/{borrower}/active', [BorrowerController::class, 'setActive'])
            ->name('borrowers.active');
        Route::post('borrowers/{borrower}/login', [BorrowerController::class, 'createLogin'])
            ->name('borrowers.login.create');
        Route::put('borrowers/{borrower}/login', [BorrowerController::class, 'resetLogin'])
            ->name('borrowers.login.reset');
        Route::get('/circulation', [CirculationDeskController::class, 'index'])
            ->name('circulation.desk');
        Route::post('/circulation/issue', [CirculationDeskController::class, 'issue'])
            ->name('circulation.issue');
        Route::get('/circulation/loans', [LoanController::class, 'index'])
            ->name('circulation.loans.index');
        Route::post('/circulation/loans/{transaction}/return', [LoanController::class, 'recordReturn'])
            ->name('circulation.loans.return');
        Route::post('/circulation/loans/{transaction}/renew', [LoanController::class, 'renew'])
            ->name('circulation.loans.renew');
        Route::post('/circulation/loans/{transaction}/lost', [LoanController::class, 'markLost'])
            ->name('circulation.loans.lost');
        Route::patch('/circulation/loans/{transaction}/fine', [LoanController::class, 'overrideFine'])
            ->name('circulation.loans.fine');

        Route::prefix('reports')
            ->name('reports.')
            ->group(function (): void {
                Route::get('/', [ReportController::class, 'index'])->name('index');
                Route::get('/{report}', [ReportController::class, 'show'])
                    ->where('report', 'most-borrowed|overdue|circulation|inventory')
                    ->name('show');
                Route::get('/{report}/print', [ReportController::class, 'print'])
                    ->where('report', 'most-borrowed|overdue|circulation|inventory')
                    ->name('print');
            });
    });

    Route::prefix('reports')
        ->name('reports.')
        ->middleware('role:admin')
        ->group(function (): void {
            Route::get('/{report}/csv', [ReportController::class, 'exportCsv'])
                ->where('report', 'most-borrowed|overdue|circulation|inventory')
                ->name('csv');
        });

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function (): void {
            Route::resource('announcements', AdminAnnouncementController::class)->except(['show']);
            Route::get('inquiries', [AdminInquiryController::class, 'index'])->name('inquiries.index');
            Route::get('inquiries/{inquiry}', [AdminInquiryController::class, 'show'])->name('inquiries.show');
            Route::patch('inquiries/{inquiry}/read', [AdminInquiryController::class, 'markRead'])
                ->name('inquiries.read');
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::resource('staff', StaffController::class)->except(['show', 'destroy']);
            Route::patch('staff/{staff}/active', [StaffController::class, 'setActive'])->name('staff.active');
            Route::put('staff/{staff}/password', [StaffController::class, 'resetPassword'])
                ->name('staff.password.reset');
            Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        });
});
