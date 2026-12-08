<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            'school_address' => '[School Address]',
            'librarian_name' => '[Librarian Name]',
            'school_email' => '[School Email]',
            'school_phone' => '[School Phone]',
            'library_hours' => '[Library Hours]',
            'max_books_student' => '2',
            'max_books_teacher' => '5',
            'loan_days_student' => '7',
            'loan_days_teacher' => '14',
            'max_renewals' => '1',
            'block_overdue_loans' => '1',
            'fine_per_overdue_day' => '0.00',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (['Fiction', 'Science', 'Filipiniana', 'Storybooks', 'Reference'] as $name) {
            Category::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => str($name)->slug()->toString()],
            );
        }

        if (! User::query()->where('role', UserRole::Admin->value)->exists()) {
            $username = config('library.admin_username');
            $password = config('library.admin_initial_password');

            if (! is_string($username) || $username === '' || ! is_string($password) || $password === '') {
                throw new \RuntimeException('ADMIN_USERNAME and ADMIN_INITIAL_PASSWORD are required when no Admin user exists.');
            }

            User::query()->forceCreate([
                'name' => 'Head Librarian',
                'username' => $username,
                'email' => null,
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'is_active' => true,
                'must_change_password' => true,
            ]);
        }

        if (config('library.seed_demo_data') && Book::query()->doesntExist()) {
            $this->call(DemoSeeder::class);
        }
    }
}
