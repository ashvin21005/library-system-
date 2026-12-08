<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\User;
use App\Policies\BookCopyPolicy;
use App\Policies\BookPolicy;
use App\Policies\BorrowerPolicy;
use App\Policies\BorrowTransactionPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Book::class, BookPolicy::class);
        Gate::policy(BookCopy::class, BookCopyPolicy::class);
        Gate::policy(Borrower::class, BorrowerPolicy::class);
        Gate::policy(BorrowTransaction::class, BorrowTransactionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
