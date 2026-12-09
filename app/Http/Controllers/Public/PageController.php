<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(SettingsService $settings): View
    {
        return view('pages.about', [
            'settings' => $this->publicSettings($settings),
        ]);
    }

    public function rules(SettingsService $settings): View
    {
        return view('pages.rules', [
            'settings' => $this->publicSettings($settings),
            'studentLimit' => $settings->integer('max_books_student'),
            'teacherLimit' => $settings->integer('max_books_teacher'),
            'studentLoanDays' => $settings->integer('loan_days_student'),
            'teacherLoanDays' => $settings->integer('loan_days_teacher'),
            'maximumRenewals' => $settings->integer('max_renewals'),
            'blocksOverdue' => $settings->boolean('block_overdue_loans'),
            'finePerOverdueDay' => $settings->decimal('fine_per_overdue_day'),
        ]);
    }

    public function contact(SettingsService $settings): View
    {
        return view('pages.contact', [
            'settings' => $this->publicSettings($settings),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function publicSettings(SettingsService $settings): array
    {
        return array_intersect_key(
            $settings->all(),
            array_flip(['school_address', 'librarian_name', 'school_email', 'school_phone', 'library_hours']),
        );
    }
}
