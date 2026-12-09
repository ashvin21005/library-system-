<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_displays_live_collection_and_circulation_counts_without_borrower_details(): void
    {
        $staff = User::factory()->create();
        $books = Book::factory()->count(2)->create();
        $copies = collect([
            BookCopy::factory()->for($books[0])->create(),
            BookCopy::factory()->for($books[1])->create(),
        ]);
        BorrowTransaction::factory()->create([
            'book_copy_id' => $copies[0]->id,
            'status' => LoanStatus::Open,
            'due_date' => today()->subDay()->toDateString(),
            'return_date' => null,
        ]);
        BorrowTransaction::factory()->create([
            'book_copy_id' => $copies[1]->id,
            'status' => LoanStatus::Open,
            'due_date' => today()->toDateString(),
            'return_date' => null,
        ]);
        ActivityLog::query()->create([
            'user_id' => $staff->id,
            'action' => 'loan_issued',
            'subject_type' => BorrowTransaction::class,
            'subject_id' => 1,
            'description' => 'Issued to STU-PRIVATE-100.',
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalTitles', 2)
            ->assertViewHas('totalCopies', 2)
            ->assertViewHas('onLoanCount', 2)
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('dueTodayCount', 1)
            ->assertDontSee('STU-PRIVATE-100');
    }

    public function test_borrower_cannot_open_staff_dashboard(): void
    {
        $borrower = User::factory()->borrower()->create();

        $this->actingAs($borrower)->get(route('dashboard'))->assertForbidden();
    }
}
