<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class SaveLibrarySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Setting::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'school_address' => ['required', 'string', 'max:1000'],
            'librarian_name' => ['required', 'string', 'max:255'],
            'school_email' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== '[School Email]' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                        $fail('Enter a valid email address or keep the placeholder.');
                    }
                },
            ],
            'school_phone' => ['required', 'string', 'max:255'],
            'library_hours' => ['required', 'string', 'max:500'],
            'max_books_student' => ['required', 'integer', 'between:1,20'],
            'max_books_teacher' => ['required', 'integer', 'between:1,20'],
            'loan_days_student' => ['required', 'integer', 'between:1,90'],
            'loan_days_teacher' => ['required', 'integer', 'between:1,90'],
            'max_renewals' => ['required', 'integer', 'between:0,10'],
            'block_overdue_loans' => ['required', 'boolean'],
            'fine_per_overdue_day' => ['required', 'decimal:0,2', 'between:0,999999.99'],
        ];
    }
}
