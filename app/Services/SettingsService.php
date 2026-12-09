<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SettingsService
{
    /**
     * @var array<string, string>
     */
    private const DEFAULTS = [
        'max_books_student' => '2',
        'max_books_teacher' => '5',
        'loan_days_student' => '7',
        'loan_days_teacher' => '14',
        'max_renewals' => '1',
        'block_overdue_loans' => '1',
        'fine_per_overdue_day' => '0.00',
        'school_address' => '[School Address]',
        'librarian_name' => '[Librarian Name]',
        'school_email' => '[School Email]',
        'school_phone' => '[School Phone]',
        'library_hours' => '[Library Hours]',
    ];

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        $storedValues = Setting::query()->pluck('value', 'key')->all();
        $settings = self::DEFAULTS;

        foreach ($storedValues as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS) && is_string($value) && trim($value) !== '') {
                $settings[$key] = $value;
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, string>  $values
     */
    public function update(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                throw new InvalidArgumentException("Unknown library setting [{$key}].");
            }
        }

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }

    public function integer(string $key): int
    {
        $value = $this->value($key);
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer === false || $integer < 0) {
            throw new RuntimeException("Library setting [{$key}] must be a non-negative integer.");
        }

        return $integer;
    }

    public function boolean(string $key): bool
    {
        $value = filter_var($this->value($key), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($value === null) {
            throw new RuntimeException("Library setting [{$key}] must be a boolean.");
        }

        return $value;
    }

    public function decimal(string $key): float
    {
        $value = $this->value($key);

        if (
            ! is_numeric($value)
            || ! is_finite((float) $value)
            || (float) $value < 0
            || (float) $value > 999999.99
        ) {
            throw new RuntimeException("Library setting [{$key}] must be a non-negative number.");
        }

        return (float) $value;
    }

    private function value(string $key): string
    {
        if (! array_key_exists($key, self::DEFAULTS)) {
            throw new InvalidArgumentException("Unknown library setting [{$key}].");
        }

        $value = Setting::query()->where('key', $key)->value('value');

        return is_string($value) ? $value : self::DEFAULTS[$key];
    }
}
