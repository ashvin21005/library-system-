<?php

namespace Tests\Feature;

use App\Enums\BorrowerType;
use App\Enums\CopyStatus;
use App\Enums\GradeBand;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_is_idempotent(): void
    {
        config([
            'library.admin_username' => 'phase1-admin',
            'library.admin_initial_password' => 'Temporary!Password123',
            'library.seed_demo_data' => false,
        ]);

        $this->seed(ProductionSeeder::class);

        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $originalPassword = $admin->password;

        $this->seed(ProductionSeeder::class);

        $this->assertSame(12, Setting::query()->count());
        $this->assertSame(5, Category::query()->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
        $this->assertSame($originalPassword, $admin->fresh()->password);
    }

    public function test_database_rejects_a_second_open_loan_for_the_same_copy(): void
    {
        $admin = User::query()->forceCreate([
            'name' => 'Test Admin',
            'username' => 'test-admin',
            'email' => null,
            'password' => 'password',
            'role' => UserRole::Admin,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $category = Category::query()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'description' => null,
        ]);
        $book = Book::query()->create([
            'title' => 'Test Book',
            'subtitle' => null,
            'author' => 'Test Author',
            'isbn' => null,
            'category_id' => $category->id,
            'grade_band' => GradeBand::AllLevels,
            'publisher' => null,
            'published_year' => null,
            'cover_path' => null,
            'synopsis' => null,
            'is_featured' => false,
            'archived_at' => null,
        ]);
        $copy = BookCopy::query()->forceCreate([
            'book_id' => $book->id,
            'shelf_id' => null,
            'accession_number' => 'TEST-001',
            'status' => CopyStatus::Available,
            'condition_notes' => null,
            'acquired_at' => now()->toDateString(),
        ]);
        $borrower = Borrower::query()->create([
            'user_id' => null,
            'borrower_no' => 'TEST-B001',
            'type' => BorrowerType::Student,
            'first_name' => 'Test',
            'last_name' => 'Borrower',
            'grade_level' => 'Grade 1',
            'section' => null,
            'department' => null,
            'contact_info' => null,
            'is_active' => true,
        ]);

        $loan = [
            'book_copy_id' => $copy->id,
            'open_copy_id' => $copy->id,
            'borrower_id' => $borrower->id,
            'issued_by' => $admin->id,
            'received_by' => null,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'return_date' => null,
            'renewal_count' => 0,
            'status' => LoanStatus::Open,
            'fine_amount' => 0,
            'remarks' => null,
        ];

        BorrowTransaction::query()->forceCreate($loan);

        $this->expectException(UniqueConstraintViolationException::class);
        BorrowTransaction::query()->forceCreate($loan);
    }

    public function test_demo_seeder_creates_fictional_inventory_and_overdue_loan(): void
    {
        config([
            'library.admin_username' => 'demo-admin',
            'library.admin_initial_password' => 'Temporary!Password123',
            'library.seed_demo_data' => true,
        ]);

        $this->seed(ProductionSeeder::class);

        $this->assertSame(20, Book::query()->count());
        $this->assertSame(10, Borrower::query()->count());
        $this->assertSame(40, BookCopy::query()->count());
        $this->assertSame(1, BorrowTransaction::query()->overdue()->count());
    }
}
