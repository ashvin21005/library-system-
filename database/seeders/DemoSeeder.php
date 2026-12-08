<?php

namespace Database\Seeders;

use App\Enums\BorrowerType;
use App\Enums\CopyStatus;
use App\Enums\GradeBand;
use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = Category::query()->where('name', 'Fiction')->firstOrFail();
        $staff = User::query()->firstOrFail();

        for ($index = 1; $index <= 20; $index++) {
            $book = Book::query()->create([
                'title' => "Fictional Story {$index}",
                'subtitle' => null,
                'author' => 'Demo Author',
                'isbn' => null,
                'category_id' => $category->id,
                'grade_band' => $index <= 10 ? GradeBand::Grades1To3 : GradeBand::Grades4To6,
                'publisher' => 'Fictional Demo Press',
                'published_year' => 2024,
                'cover_path' => null,
                'synopsis' => 'A clearly fictional demo story for local library testing.',
                'is_featured' => $index <= 4,
                'archived_at' => null,
            ]);

            for ($copyNumber = 1; $copyNumber <= 2; $copyNumber++) {
                BookCopy::query()->create([
                    'book_id' => $book->id,
                    'shelf_id' => null,
                    'accession_number' => "DEMO-{$index}-{$copyNumber}",
                    'status' => CopyStatus::Available,
                    'condition_notes' => null,
                    'acquired_at' => now()->toDateString(),
                ]);
            }
        }

        $firstCopy = BookCopy::query()->firstOrFail();
        $borrower = null;

        for ($borrowerIndex = 1; $borrowerIndex <= 10; $borrowerIndex++) {
            $demoBorrower = Borrower::query()->create([
                'borrower_no' => "DEMO-B{$borrowerIndex}",
                'type' => $borrowerIndex <= 8 ? BorrowerType::Student : BorrowerType::Teacher,
                'first_name' => 'Demo',
                'last_name' => "Borrower {$borrowerIndex}",
                'grade_level' => $borrowerIndex <= 8 ? 'Grade 1' : null,
                'section' => $borrowerIndex <= 8 ? 'Demo' : null,
                'department' => $borrowerIndex > 8 ? 'Demo Department' : null,
                'contact_info' => null,
                'is_active' => true,
            ]);

            $borrower ??= $demoBorrower;
        }
        $firstCopy->update(['status' => CopyStatus::Borrowed]);
        BorrowTransaction::query()->create([
            'book_copy_id' => $firstCopy->id,
            'open_copy_id' => $firstCopy->id,
            'borrower_id' => $borrower->id,
            'issued_by' => $staff->id,
            'received_by' => null,
            'borrow_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDays(3)->toDateString(),
            'return_date' => null,
            'renewal_count' => 0,
            'status' => LoanStatus::Open,
            'fine_amount' => 0,
            'remarks' => 'Demo overdue loan',
        ]);
    }
}
