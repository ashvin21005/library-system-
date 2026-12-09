<?php

namespace Tests\Feature;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CirculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_rolls_weekend_due_dates_forward_and_updates_available_copy_count(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $copy = BookCopy::factory()->create(['accession_number' => 'ACC-ISSUE-1']);

        $this->actingAs($staff)
            ->post(route('circulation.issue'), [
                'borrower_id' => $borrower->id,
                'accession_number' => $copy->accession_number,
                'remarks' => 'Class reading.',
            ])
            ->assertRedirect(route('circulation.loans.index'))
            ->assertSessionHas('status', 'Copy issued. Due date: Dec 21, 2026.');

        $loan = BorrowTransaction::query()->firstOrFail();
        $this->assertSame(LoanStatus::Open, $loan->status);
        $this->assertSame('2026-12-21', $loan->due_date->toDateString());
        $this->assertSame($copy->id, $loan->open_copy_id);
        $this->assertSame(CopyStatus::Borrowed, $copy->fresh()->status);
        $this->assertSame(0, BookCopy::query()->where('status', CopyStatus::Available)->count());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'loan_issued',
            'subject_type' => BorrowTransaction::class,
            'subject_id' => $loan->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'loan_issued',
            'description' => "Issued copy {$copy->accession_number}.",
        ]);
    }

    public function test_due_today_is_not_overdue_and_does_not_block_another_issue(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $this->createOpenLoan($borrower, $staff, '2026-12-12');
        $copy = BookCopy::factory()->create(['accession_number' => 'ACC-DUE-TODAY']);

        $this->assertSame(0, BorrowTransaction::query()->overdue()->count());
        $this->assertSame(1, BorrowTransaction::query()->dueToday()->count());

        $this->actingAs($staff)
            ->post(route('circulation.issue'), [
                'borrower_id' => $borrower->id,
                'accession_number' => $copy->accession_number,
            ])
            ->assertRedirect(route('circulation.loans.index'));

        $this->assertDatabaseHas('borrow_transactions', [
            'book_copy_id' => $copy->id,
            'borrower_id' => $borrower->id,
            'status' => LoanStatus::Open->value,
        ]);
    }

    public function test_inactive_borrower_is_refused_without_changing_copy_or_creating_a_loan(): void
    {
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create(['is_active' => false]);
        $copy = BookCopy::factory()->create(['accession_number' => 'ACC-INACTIVE']);

        $this->actingAs($staff)
            ->from(route('circulation.desk'))
            ->post(route('circulation.issue'), [
                'borrower_id' => $borrower->id,
                'accession_number' => $copy->accession_number,
            ])
            ->assertRedirect(route('circulation.desk'))
            ->assertSessionHasErrors([
                'borrower' => 'This borrower is inactive and cannot borrow books.',
            ]);

        $this->assertDatabaseCount('borrow_transactions', 0);
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_borrower_at_loan_limit_is_refused_without_changing_the_requested_copy(): void
    {
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $this->createOpenLoan($borrower, $staff, today()->addDays(3)->toDateString());
        $this->createOpenLoan($borrower, $staff, today()->addDays(4)->toDateString());
        $copy = BookCopy::factory()->create(['accession_number' => 'ACC-LIMIT']);

        $this->actingAs($staff)
            ->from(route('circulation.desk'))
            ->post(route('circulation.issue'), [
                'borrower_id' => $borrower->id,
                'accession_number' => $copy->accession_number,
            ])
            ->assertSessionHasErrors([
                'borrower' => 'This borrower has reached the maximum number of books.',
            ]);

        $this->assertSame(2, BorrowTransaction::query()->open()->count());
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);
    }

    public function test_overdue_borrower_is_blocked_and_setting_can_disable_the_block(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $this->createOpenLoan($borrower, $staff, '2026-12-11');
        $blockedCopy = BookCopy::factory()->create(['accession_number' => 'ACC-OVERDUE-BLOCK']);

        $this->actingAs($staff)
            ->from(route('circulation.desk'))
            ->post(route('circulation.issue'), [
                'borrower_id' => $borrower->id,
                'accession_number' => $blockedCopy->accession_number,
            ])
            ->assertSessionHasErrors([
                'borrower' => 'This borrower has an overdue book and cannot borrow another book.',
            ]);

        $this->setSetting('block_overdue_loans', '0');
        $allowedCopy = BookCopy::factory()->create(['accession_number' => 'ACC-OVERDUE-ALLOW']);
        $this->post(route('circulation.issue'), [
            'borrower_id' => $borrower->id,
            'accession_number' => $allowedCopy->accession_number,
        ])->assertRedirect(route('circulation.loans.index'));

        $this->assertSame(CopyStatus::Available, $blockedCopy->fresh()->status);
        $this->assertSame(CopyStatus::Borrowed, $allowedCopy->fresh()->status);
    }

    public function test_unavailable_copy_and_archived_book_are_refused(): void
    {
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $unavailable = BookCopy::factory()->create(['accession_number' => 'ACC-NOT-AVAILABLE']);
        $unavailable->forceFill(['status' => CopyStatus::Damaged])->save();
        $archivedBook = Book::factory()->create(['archived_at' => now()]);
        $archivedCopy = BookCopy::factory()->create([
            'book_id' => $archivedBook->id,
            'accession_number' => 'ACC-ARCHIVED',
        ]);

        $this->actingAs($staff)
            ->from(route('circulation.desk'))
            ->post(route('circulation.issue'), [
                'borrower_id' => $borrower->id,
                'accession_number' => $unavailable->accession_number,
            ])
            ->assertSessionHasErrors([
                'accession_number' => 'This copy is not available for borrowing.',
            ]);

        $this->post(route('circulation.issue'), [
            'borrower_id' => $borrower->id,
            'accession_number' => $archivedCopy->accession_number,
        ])->assertSessionHasErrors([
            'accession_number' => 'This book has been archived and cannot be borrowed.',
        ]);

        $this->assertDatabaseCount('borrow_transactions', 0);
        $this->assertSame(CopyStatus::Damaged, $unavailable->fresh()->status);
        $this->assertSame(CopyStatus::Available, $archivedCopy->fresh()->status);
    }

    public function test_returning_a_due_today_copy_sets_zero_fine_and_restores_availability(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $this->setSetting('fine_per_overdue_day', '2.50');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createOpenLoan($borrower, $staff, '2026-12-12');

        $this->actingAs($staff)
            ->post(route('circulation.loans.return', $loan), ['condition' => 'good'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Book return recorded.');

        $this->assertSame(LoanStatus::Returned, $loan->fresh()->status);
        $this->assertNull($loan->fresh()->open_copy_id);
        $this->assertSame('2026-12-12', $loan->fresh()->return_date->toDateString());
        $this->assertSame('0.00', $loan->fresh()->fine_amount);
        $this->assertSame(CopyStatus::Available, $loan->copy->fresh()->status);
        $this->assertSame(1, BookCopy::query()->where('status', CopyStatus::Available)->count());
    }

    public function test_overdue_return_calculates_fine_and_damaged_copy_stays_unavailable(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $this->setSetting('fine_per_overdue_day', '2.50');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createOpenLoan($borrower, $staff, '2026-12-09');

        $this->actingAs($staff)
            ->post(route('circulation.loans.return', $loan), [
                'condition' => 'damaged',
                'condition_notes' => 'Cover torn.',
            ])
            ->assertRedirect();

        $this->assertSame('7.50', $loan->fresh()->fine_amount);
        $this->assertSame('Cover torn.', $loan->copy->fresh()->condition_notes);
        $this->assertSame(CopyStatus::Damaged, $loan->copy->fresh()->status);
        $this->assertSame(0, BookCopy::query()->where('status', CopyStatus::Available)->count());
    }

    public function test_return_refuses_invalid_condition_and_refuses_a_second_return(): void
    {
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createOpenLoan($borrower, $staff, today()->toDateString());
        $this->actingAs($staff);

        $this->from(route('circulation.loans.index'))
            ->post(route('circulation.loans.return', $loan), ['condition' => 'lost'])
            ->assertSessionHasErrors('condition');

        $this->post(route('circulation.loans.return', $loan), ['condition' => 'good'])
            ->assertRedirect();
        $this->from(route('circulation.loans.index'))
            ->post(route('circulation.loans.return', $loan), ['condition' => 'good'])
            ->assertSessionHasErrors([
                'loan' => 'This loan has already been closed.',
            ]);

        $this->assertSame(1, ActivityLog::query()->where('action', 'loan_returned')->count());
    }

    public function test_renewal_moves_weekend_due_date_forward_and_never_shortens_a_later_date(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createOpenLoan($borrower, $staff, '2026-12-13');

        $this->actingAs($staff)
            ->post(route('circulation.loans.renew', $loan))
            ->assertRedirect();

        $this->assertSame('2026-12-21', $loan->fresh()->due_date->toDateString());
        $this->assertSame(1, $loan->fresh()->renewal_count);

        $this->setSetting('max_renewals', '2');
        $laterLoan = $this->createOpenLoan($borrower, $staff, '2027-01-01');
        $this->post(route('circulation.loans.renew', $laterLoan))
            ->assertRedirect();

        $this->assertSame('2027-01-01', $laterLoan->fresh()->due_date->toDateString());
        $this->assertSame(1, $laterLoan->fresh()->renewal_count);
    }

    public function test_overdue_or_fully_renewed_loans_cannot_be_renewed(): void
    {
        $this->travelTo('2026-12-12 08:00:00');
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $overdueLoan = $this->createOpenLoan($borrower, $staff, '2026-12-11');
        $renewedLoan = $this->createOpenLoan($borrower, $staff, '2026-12-13', 1);

        $this->actingAs($staff)
            ->from(route('circulation.loans.index'))
            ->post(route('circulation.loans.renew', $overdueLoan))
            ->assertSessionHasErrors(['loan' => 'An overdue loan cannot be renewed.']);

        $this->post(route('circulation.loans.renew', $renewedLoan))
            ->assertSessionHasErrors([
                'loan' => 'This loan has reached the maximum number of renewals.',
            ]);

        $this->assertSame('2026-12-11', $overdueLoan->fresh()->due_date->toDateString());
        $this->assertSame(1, $renewedLoan->fresh()->renewal_count);
    }

    public function test_admin_can_mark_loan_lost_and_staff_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $forbiddenLoan = $this->createOpenLoan($borrower, $staff, today()->addDays(2)->toDateString());
        $this->actingAs($staff)
            ->post(route('circulation.loans.lost', $forbiddenLoan))
            ->assertForbidden();

        $lostLoan = $this->createOpenLoan($borrower, $admin, today()->addDays(2)->toDateString());
        $this->actingAs($admin)
            ->post(route('circulation.loans.lost', $lostLoan), ['remarks' => 'Confirmed lost.'])
            ->assertRedirect();

        $this->assertSame(LoanStatus::Lost, $lostLoan->fresh()->status);
        $this->assertNull($lostLoan->fresh()->open_copy_id);
        $this->assertSame('Confirmed lost.', $lostLoan->fresh()->remarks);
        $this->assertSame(CopyStatus::Lost, $lostLoan->copy->fresh()->status);
    }

    public function test_admin_can_override_fines_and_staff_cannot(): void
    {
        $this->setSetting('fine_per_overdue_day', '1.00');
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $forbiddenLoan = $this->createReturnedLoan($borrower, $staff);
        $this->actingAs($staff)
            ->patch(route('circulation.loans.fine', $forbiddenLoan), [
                'fine_amount' => '2.00',
                'reason' => 'Not authorized.',
            ])
            ->assertForbidden();

        $loan = $this->createReturnedLoan($borrower, $admin);
        $this->actingAs($admin)
            ->patch(route('circulation.loans.fine', $loan), [
                'fine_amount' => '3.50',
                'reason' => 'Approved correction.',
            ])
            ->assertRedirect();

        $this->assertSame('3.50', $loan->fresh()->fine_amount);
        $this->assertStringContainsString('Fine adjustment: Approved correction.', $loan->fresh()->remarks);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'loan_fine_overridden',
            'subject_id' => $loan->id,
        ]);
    }

    public function test_staff_cannot_access_admin_only_borrower_or_loan_actions(): void
    {
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createOpenLoan($borrower, $staff, today()->addDays(2)->toDateString());

        $this->actingAs($staff)
            ->patch(route('borrowers.active', $borrower), ['active' => false])
            ->assertForbidden();

        $this->post(route('borrowers.login.create', $borrower), [
            'username' => 'new-borrower',
            'password' => 'TemporaryPassword123',
            'password_confirmation' => 'TemporaryPassword123',
        ])->assertForbidden();

        $this->post(route('circulation.loans.lost', $loan))->assertForbidden();
        $this->patch(route('circulation.loans.fine', $loan), [
            'fine_amount' => '1.00',
            'reason' => 'Not authorized.',
        ])->assertForbidden();

        $this->assertSame(LoanStatus::Open, $loan->fresh()->status);
        $this->assertTrue($borrower->fresh()->is_active);
    }

    public function test_fine_fields_are_hidden_when_fines_are_disabled(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createReturnedLoan($borrower, $staff, '4.00');

        $this->actingAs($admin)
            ->get(route('circulation.loans.index', ['filter' => 'returned']))
            ->assertOk()
            ->assertDontSee('<th scope="col">Fine</th>', false);

        $this->get(route('borrowers.show', $borrower))
            ->assertOk()
            ->assertDontSee('<th scope="col">Fine</th>', false);

        $this->patch(route('circulation.loans.fine', $loan), [
            'fine_amount' => '0.00',
            'reason' => 'Fines are disabled.',
        ])->assertSessionHasErrors([
            'fine_amount' => 'Fine adjustments are unavailable while fines are turned off.',
        ]);

        $this->assertSame('4.00', $loan->fresh()->fine_amount);
    }

    public function test_policy_allows_staff_to_issue_and_return_but_only_admin_to_mark_lost_or_override(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = $this->createOpenLoan($borrower, $staff, today()->addDays(2)->toDateString());

        $this->assertTrue(Gate::forUser($staff)->allows('viewAny', BorrowTransaction::class));
        $this->assertTrue(Gate::forUser($staff)->allows('update', $loan));
        $this->assertTrue(Gate::forUser($staff)->allows('renew', $loan));
        $this->assertFalse(Gate::forUser($staff)->allows('markLost', $loan));
        $this->assertFalse(Gate::forUser($staff)->allows('overrideFine', $loan));
        $this->assertTrue(Gate::forUser($admin)->allows('markLost', $loan));
        $this->assertTrue(Gate::forUser($admin)->allows('overrideFine', $loan));
    }

    private function createOpenLoan(
        Borrower $borrower,
        User $issuer,
        string $dueDate,
        int $renewalCount = 0,
    ): BorrowTransaction {
        $copy = BookCopy::factory()->create();
        $copy->forceFill(['status' => CopyStatus::Borrowed])->save();

        return BorrowTransaction::query()->forceCreate([
            'book_copy_id' => $copy->id,
            'open_copy_id' => $copy->id,
            'borrower_id' => $borrower->id,
            'issued_by' => $issuer->id,
            'received_by' => null,
            'borrow_date' => today()->toDateString(),
            'due_date' => $dueDate,
            'return_date' => null,
            'renewal_count' => $renewalCount,
            'status' => LoanStatus::Open,
            'fine_amount' => '0.00',
            'remarks' => null,
        ]);
    }

    private function createReturnedLoan(
        Borrower $borrower,
        User $issuer,
        string $fineAmount = '0.00',
    ): BorrowTransaction {
        $copy = BookCopy::factory()->create();

        return BorrowTransaction::query()->forceCreate([
            'book_copy_id' => $copy->id,
            'open_copy_id' => null,
            'borrower_id' => $borrower->id,
            'issued_by' => $issuer->id,
            'received_by' => $issuer->id,
            'borrow_date' => today()->subDays(5)->toDateString(),
            'due_date' => today()->subDays(3)->toDateString(),
            'return_date' => today()->toDateString(),
            'renewal_count' => 0,
            'status' => LoanStatus::Returned,
            'fine_amount' => $fineAmount,
            'remarks' => null,
        ]);
    }

    private function setSetting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
