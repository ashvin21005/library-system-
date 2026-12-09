<?php

namespace App\Services;

use App\Enums\BorrowerType;
use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CirculationService
{
    public function __construct(private SettingsService $settings) {}

    public function issue(Borrower $borrower, string $accessionNumber, User $issuedBy, ?string $remarks = null): BorrowTransaction
    {
        return DB::transaction(function () use ($borrower, $accessionNumber, $issuedBy, $remarks): BorrowTransaction {
            $lockedBorrower = Borrower::query()
                ->whereKey($borrower->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedBorrower->is_active) {
                $this->refuse('borrower', 'This borrower is inactive and cannot borrow books.');
            }

            $copy = BookCopy::query()
                ->where('accession_number', $accessionNumber)
                ->lockForUpdate()
                ->first();

            if ($copy === null) {
                $this->refuse('accession_number', 'No copy was found with that accession number.');
            }

            if ($copy->status !== CopyStatus::Available) {
                $this->refuse('accession_number', 'This copy is not available for borrowing.');
            }

            $book = Book::query()
                ->whereKey($copy->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($book->archived_at !== null) {
                $this->refuse('accession_number', 'This book has been archived and cannot be borrowed.');
            }

            $loanLimit = $this->settings->integer(
                $lockedBorrower->type === BorrowerType::Student ? 'max_books_student' : 'max_books_teacher',
            );
            $openLoans = BorrowTransaction::query()
                ->open()
                ->where('borrower_id', $lockedBorrower->id);

            if ($openLoans->count() >= $loanLimit) {
                $this->refuse('borrower', 'This borrower has reached the maximum number of books.');
            }

            if (
                $this->settings->boolean('block_overdue_loans')
                && $openLoans->whereDate('due_date', '<', today()->toDateString())->exists()
            ) {
                $this->refuse('borrower', 'This borrower has an overdue book and cannot borrow another book.');
            }

            $loanDays = $this->settings->integer(
                $lockedBorrower->type === BorrowerType::Student ? 'loan_days_student' : 'loan_days_teacher',
            );
            $dueDate = $this->nextWeekday(CarbonImmutable::today(config('app.timezone'))->addDays($loanDays));

            $transaction = BorrowTransaction::query()->forceCreate([
                'book_copy_id' => $copy->id,
                'open_copy_id' => $copy->id,
                'borrower_id' => $lockedBorrower->id,
                'issued_by' => $issuedBy->id,
                'received_by' => null,
                'borrow_date' => today()->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'return_date' => null,
                'renewal_count' => 0,
                'status' => LoanStatus::Open,
                'fine_amount' => 0,
                'remarks' => $remarks,
            ]);

            $copy->forceFill(['status' => CopyStatus::Borrowed])->save();
            $this->log($issuedBy, 'loan_issued', $transaction, "Issued {$copy->accession_number} to {$lockedBorrower->borrower_no}.");

            return $transaction;
        }, 3);
    }

    public function returnBook(
        BorrowTransaction $transaction,
        User $receivedBy,
        string $condition,
        ?string $conditionNotes = null,
    ): BorrowTransaction {
        return DB::transaction(function () use ($transaction, $receivedBy, $condition, $conditionNotes): BorrowTransaction {
            $loan = BorrowTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== LoanStatus::Open || $loan->open_copy_id === null) {
                $this->refuse('loan', 'This loan has already been closed.');
            }

            $copy = BookCopy::query()
                ->whereKey($loan->book_copy_id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($loan->open_copy_id !== $copy->id || $copy->status !== CopyStatus::Borrowed) {
                $this->refuse('loan', 'The loan and copy status do not match. Ask an administrator to review this record.');
            }

            if (! in_array($condition, ['good', 'damaged'], true)) {
                $this->refuse('condition', 'Choose whether the copy is in good or damaged condition.');
            }

            $returnDate = CarbonImmutable::today(config('app.timezone'));
            $dueDate = CarbonImmutable::parse($loan->due_date->toDateString(), config('app.timezone'));
            $overdueDays = $returnDate->greaterThan($dueDate) ? (int) $dueDate->diffInDays($returnDate) : 0;
            $fineAmount = number_format(
                $overdueDays * $this->settings->decimal('fine_per_overdue_day'),
                2,
                '.',
                '',
            );
            $copyStatus = $condition === 'damaged' ? CopyStatus::Damaged : CopyStatus::Available;

            if ($conditionNotes !== null) {
                $copy->condition_notes = $conditionNotes;
            }
            $copy->forceFill(['status' => $copyStatus])->save();
            $loan->forceFill([
                'status' => LoanStatus::Returned,
                'return_date' => $returnDate->toDateString(),
                'received_by' => $receivedBy->id,
                'open_copy_id' => null,
                'fine_amount' => $fineAmount,
            ])->save();
            $this->log($receivedBy, 'loan_returned', $loan, "Returned {$copy->accession_number} as {$condition}.");

            return $loan;
        }, 3);
    }

    public function renew(BorrowTransaction $transaction, User $renewedBy): BorrowTransaction
    {
        return DB::transaction(function () use ($transaction, $renewedBy): BorrowTransaction {
            $loan = BorrowTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== LoanStatus::Open || $loan->open_copy_id === null) {
                $this->refuse('loan', 'Only open loans can be renewed.');
            }

            if ($loan->due_date->isBefore(today())) {
                $this->refuse('loan', 'An overdue loan cannot be renewed.');
            }

            $maximumRenewals = $this->settings->integer('max_renewals');

            if ($loan->renewal_count >= $maximumRenewals) {
                $this->refuse('loan', 'This loan has reached the maximum number of renewals.');
            }

            $borrower = $loan->borrower;
            $loanDays = $this->settings->integer(
                $borrower->type === BorrowerType::Student ? 'loan_days_student' : 'loan_days_teacher',
            );
            $newDueDate = $this->nextWeekday(
                CarbonImmutable::today(config('app.timezone'))->addDays($loanDays),
            );
            $currentDueDate = CarbonImmutable::parse($loan->due_date->toDateString(), config('app.timezone'));

            if ($newDueDate->lessThan($currentDueDate)) {
                $newDueDate = $currentDueDate;
            }

            $loan->forceFill([
                'due_date' => $newDueDate->toDateString(),
                'renewal_count' => $loan->renewal_count + 1,
            ])->save();
            $this->log($renewedBy, 'loan_renewed', $loan, "Renewed loan {$loan->id} until {$newDueDate->toDateString()}.");

            return $loan;
        }, 3);
    }

    public function markLost(BorrowTransaction $transaction, User $markedBy, ?string $remarks = null): BorrowTransaction
    {
        return DB::transaction(function () use ($transaction, $markedBy, $remarks): BorrowTransaction {
            $loan = BorrowTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== LoanStatus::Open || $loan->open_copy_id === null) {
                $this->refuse('loan', 'Only open loans can be marked lost.');
            }

            $copy = BookCopy::query()
                ->whereKey($loan->book_copy_id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($loan->open_copy_id !== $copy->id || $copy->status !== CopyStatus::Borrowed) {
                $this->refuse('loan', 'The loan and copy status do not match. Ask an administrator to review this record.');
            }

            $loan->forceFill([
                'status' => LoanStatus::Lost,
                'open_copy_id' => null,
                'remarks' => $this->appendRemarks($loan->remarks, $remarks),
            ])->save();
            $copy->forceFill(['status' => CopyStatus::Lost])->save();
            $this->log($markedBy, 'loan_marked_lost', $loan, "Marked {$copy->accession_number} lost.");

            return $loan;
        }, 3);
    }

    public function overrideFine(BorrowTransaction $transaction, User $overriddenBy, string $amount, string $reason): BorrowTransaction
    {
        return DB::transaction(function () use ($transaction, $overriddenBy, $amount, $reason): BorrowTransaction {
            $loan = BorrowTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== LoanStatus::Returned) {
                $this->refuse('fine_amount', 'Only returned loans can have their fine adjusted.');
            }

            if ($this->settings->decimal('fine_per_overdue_day') <= 0) {
                $this->refuse('fine_amount', 'Fine adjustments are unavailable while fines are turned off.');
            }

            $loan->forceFill([
                'fine_amount' => number_format((float) $amount, 2, '.', ''),
                'remarks' => $this->appendRemarks($loan->remarks, "Fine adjustment: {$reason}"),
            ])->save();
            $this->log($overriddenBy, 'loan_fine_overridden', $loan, "Adjusted fine for loan {$loan->id} to {$amount}.");

            return $loan;
        }, 3);
    }

    private function nextWeekday(CarbonImmutable $date): CarbonImmutable
    {
        return match ($date->dayOfWeek) {
            CarbonImmutable::SATURDAY => $date->addDays(2),
            CarbonImmutable::SUNDAY => $date->addDay(),
            default => $date,
        };
    }

    private function appendRemarks(?string $currentRemarks, ?string $newRemarks): ?string
    {
        if ($newRemarks === null || trim($newRemarks) === '') {
            return $currentRemarks;
        }

        return trim(($currentRemarks === null ? '' : $currentRemarks."\n").$newRemarks);
    }

    private function log(User $user, string $action, BorrowTransaction $transaction, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => BorrowTransaction::class,
            'subject_id' => $transaction->id,
            'description' => $description,
        ]);
    }

    private function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
