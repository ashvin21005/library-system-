<?php

namespace Tests\Feature;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_a_bom_csv_with_formula_cells_neutralized(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['title' => '=2+2']);
        $copy = BookCopy::factory()->for($book)->create();
        BorrowTransaction::factory()->create([
            'book_copy_id' => $copy->id,
            'status' => LoanStatus::Returned,
            'borrow_date' => today()->subDays(2)->toDateString(),
            'return_date' => today()->subDay()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get(route('reports.csv', 'most-borrowed'))->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringContainsString('Times borrowed', $csv);
    }

    public function test_staff_can_view_and_print_reports_but_cannot_export_csv(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        $this->get(route('reports.show', 'inventory'))->assertOk();
        $this->get(route('reports.print', 'inventory'))->assertOk();
        $this->get(route('reports.csv', 'inventory'))->assertForbidden();
    }

    public function test_reports_calculate_book_loan_overdue_circulation_and_inventory_totals(): void
    {
        $this->travelTo('2026-03-15 09:00:00');
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['title' => 'The Reading Book']);
        $borrower = Borrower::factory()->create([
            'first_name' => 'Ari',
            'last_name' => 'Reader',
        ]);
        $overdueCopy = BookCopy::factory()->for($book)->create(['status' => CopyStatus::Borrowed]);
        $returnedCopy = BookCopy::factory()->for($book)->create();

        BorrowTransaction::factory()->create([
            'book_copy_id' => $overdueCopy->id,
            'open_copy_id' => $overdueCopy->id,
            'borrower_id' => $borrower->id,
            'issued_by' => $admin->id,
            'borrow_date' => '2026-03-13',
            'due_date' => '2026-03-14',
            'return_date' => null,
            'status' => LoanStatus::Open,
        ]);
        BorrowTransaction::factory()->create([
            'book_copy_id' => $returnedCopy->id,
            'open_copy_id' => null,
            'borrower_id' => $borrower->id,
            'issued_by' => $admin->id,
            'borrow_date' => '2026-03-12',
            'due_date' => '2026-03-13',
            'return_date' => '2026-03-14',
            'status' => LoanStatus::Returned,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.show', 'most-borrowed'))
            ->assertViewHas('data', static fn (array $data): bool => $data['rows'][0] === ['The Reading Book', $book->author, 2]);

        $this->get(route('reports.show', 'overdue'))
            ->assertViewHas('data', static fn (array $data): bool => $data['rows'][0] === [
                'Ari Reader',
                $borrower->borrower_no,
                'The Reading Book',
                $overdueCopy->accession_number,
                '2026-03-14',
                1,
            ]);

        $this->get(route('reports.show', [
            'report' => 'circulation',
            'from' => '2026-03-12',
            'to' => '2026-03-15',
        ]))->assertViewHas('data', static function (array $data): bool {
            $rowsByDate = collect($data['rows'])->keyBy(0);

            return $rowsByDate['2026-03-13'][1] === 1
                && $rowsByDate['2026-03-14'][2] === 1;
        });

        $this->get(route('reports.show', 'inventory'))
            ->assertViewHas('data', static function (array $data): bool {
                return count($data['rows']) === 1
                    && $data['rows'][0][1] === 1
                    && $data['rows'][0][2] === 2
                    && $data['rows'][0][3] === 1;
            });
    }

    public function test_circulation_report_requires_a_valid_bounded_date_range(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('reports.show', [
                'report' => 'circulation',
                'from' => today()->subYears(2)->toDateString(),
                'to' => today()->toDateString(),
            ]))
            ->assertSessionHasErrors('to');

        $this->get(route('reports.show', [
            'report' => 'circulation',
            'from' => today()->toDateString(),
            'to' => today()->subDay()->toDateString(),
        ]))->assertSessionHasErrors('to');
    }
}
