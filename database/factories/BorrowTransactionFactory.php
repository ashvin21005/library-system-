<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BorrowTransaction>
 */
class BorrowTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_copy_id' => BookCopy::factory(),
            'open_copy_id' => null,
            'borrower_id' => Borrower::factory(),
            'issued_by' => User::factory(),
            'received_by' => null,
            'borrow_date' => today()->subDays(14)->toDateString(),
            'due_date' => today()->subDays(7)->toDateString(),
            'return_date' => today()->subDays(7)->toDateString(),
            'renewal_count' => 0,
            'status' => LoanStatus::Returned,
            'fine_amount' => 0,
            'remarks' => null,
        ];
    }
}
