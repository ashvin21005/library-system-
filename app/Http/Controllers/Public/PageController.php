<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const PUBLIC_SETTING_DEFAULTS = [
        'school_address' => '[School Address]',
        'librarian_name' => '[Librarian Name]',
        'school_email' => '[School Email]',
        'school_phone' => '[School Phone]',
        'library_hours' => '[Library Hours]',
    ];

    public function about(): View
    {
        return view('pages.about', [
            'settings' => $this->publicSettings(),
        ]);
    }

    public function rules(SettingsService $settings): View
    {
        return view('pages.rules', [
            'settings' => $this->publicSettings(),
            'studentLimit' => $settings->integer('max_books_student'),
            'teacherLimit' => $settings->integer('max_books_teacher'),
            'studentLoanDays' => $settings->integer('loan_days_student'),
            'teacherLoanDays' => $settings->integer('loan_days_teacher'),
            'maximumRenewals' => $settings->integer('max_renewals'),
            'blocksOverdue' => $settings->boolean('block_overdue_loans'),
            'finePerOverdueDay' => $settings->decimal('fine_per_overdue_day'),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', [
            'settings' => $this->publicSettings(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function publicSettings(): array
    {
        $values = Setting::query()
            ->whereIn('key', array_keys(self::PUBLIC_SETTING_DEFAULTS))
            ->pluck('value', 'key')
            ->all();

        foreach (self::PUBLIC_SETTING_DEFAULTS as $key => $default) {
            $value = $values[$key] ?? null;
            $values[$key] = is_string($value) && trim($value) !== '' ? $value : $default;
        }

        return $values;
    }
}
