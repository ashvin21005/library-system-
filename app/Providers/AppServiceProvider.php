<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Shelf;
use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\AnnouncementPolicy;
use App\Policies\BookCopyPolicy;
use App\Policies\BookPolicy;
use App\Policies\BorrowerPolicy;
use App\Policies\BorrowTransactionPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\InquiryPolicy;
use App\Policies\ReportPolicy;
use App\Policies\SettingPolicy;
use App\Policies\ShelfPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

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
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Shelf::class, ShelfPolicy::class);
        Gate::policy(Borrower::class, BorrowerPolicy::class);
        Gate::policy(BorrowTransaction::class, BorrowTransactionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(Inquiry::class, InquiryPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::define('view-dashboard', static fn (User $user): bool => $user->role->canAccessDashboard());
        Gate::define('view-reports', [ReportPolicy::class, 'viewAny']);
        Gate::define('export-reports', [ReportPolicy::class, 'export']);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            $this->ensurePublicStorageLink();
        }
    }

    private function ensurePublicStorageLink(): void
    {
        $link = public_path('storage');

        if (is_link($link)) {
            return;
        }

        if (file_exists($link)) {
            throw new RuntimeException('The public storage path exists but is not a symbolic link.');
        }

        if (! symlink(storage_path('app/public'), $link) && ! is_link($link)) {
            throw new RuntimeException('The public storage symbolic link could not be created.');
        }
    }
}
