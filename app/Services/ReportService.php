<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BorrowTransaction;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class ReportService
{
    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    public function generate(string $report, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return match ($report) {
            'most-borrowed' => $this->mostBorrowed(),
            'overdue' => $this->overdue(),
            'circulation' => $this->circulation($from, $to),
            'inventory' => $this->inventory(),
            default => throw new InvalidArgumentException("Unknown report [{$report}]."),
        };
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function mostBorrowed(): array
    {
        $rows = BorrowTransaction::query()
            ->join('book_copies', 'book_copies.id', '=', 'borrow_transactions.book_copy_id')
            ->join('books', 'books.id', '=', 'book_copies.book_id')
            ->select(['books.title', 'books.author'])
            ->selectRaw('COUNT(borrow_transactions.id) AS borrow_count')
            ->groupBy('books.id', 'books.title', 'books.author')
            ->orderByDesc('borrow_count')
            ->orderBy('books.title')
            ->limit(50)
            ->get()
            ->map(static fn (object $row): array => [
                (string) $row->title,
                (string) $row->author,
                (int) $row->borrow_count,
            ])
            ->all();

        return [
            'title' => 'Most borrowed books',
            'headings' => ['Book', 'Author', 'Times borrowed'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function overdue(): array
    {
        $loans = BorrowTransaction::query()
            ->overdue()
            ->with(['borrower', 'copy.book'])
            ->orderBy('due_date')
            ->get();

        return [
            'title' => 'Overdue loans',
            'headings' => ['Borrower', 'Borrower number', 'Book', 'Accession number', 'Due date', 'Days overdue'],
            'rows' => $loans->map(static fn (BorrowTransaction $loan): array => [
                $loan->borrower->first_name.' '.$loan->borrower->last_name,
                $loan->borrower->borrower_no,
                $loan->copy->book->title,
                $loan->copy->accession_number,
                $loan->due_date->toDateString(),
                (int) $loan->due_date->diffInDays(today()),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function circulation(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $issuedByDay = BorrowTransaction::query()
            ->whereBetween('borrow_date', [$from->toDateString(), $to->toDateString()])
            ->select([])
            ->selectRaw('borrow_date AS report_date, COUNT(*) AS quantity')
            ->groupBy('borrow_date')
            ->pluck('quantity', 'report_date');
        $returnedByDay = BorrowTransaction::query()
            ->whereNotNull('return_date')
            ->whereBetween('return_date', [$from->toDateString(), $to->toDateString()])
            ->select([])
            ->selectRaw('return_date AS report_date, COUNT(*) AS quantity')
            ->groupBy('return_date')
            ->pluck('quantity', 'report_date');
        $rows = [];

        for ($date = $from; $date->lessThanOrEqualTo($to); $date = $date->addDay()) {
            $day = $date->toDateString();
            $rows[] = [
                $day,
                (int) ($issuedByDay[$day] ?? 0),
                (int) ($returnedByDay[$day] ?? 0),
            ];
        }

        return [
            'title' => 'Circulation by date',
            'headings' => ['Date', 'Loans issued', 'Loans returned'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function inventory(): array
    {
        $status = CopyStatus::Available->value;
        $rows = Book::query()
            ->leftJoin('categories', 'categories.id', '=', 'books.category_id')
            ->leftJoin('book_copies', 'book_copies.book_id', '=', 'books.id')
            ->select([])
            ->selectRaw(
                'COALESCE(categories.name, ?) AS category, COUNT(DISTINCT books.id) AS title_count, COUNT(book_copies.id) AS copy_count, SUM(CASE WHEN book_copies.status = ? THEN 1 ELSE 0 END) AS available_count',
                ['Uncategorized', $status],
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('category')
            ->get()
            ->map(static fn (object $row): array => [
                (string) $row->category,
                (int) $row->title_count,
                (int) $row->copy_count,
                (int) $row->available_count,
            ])
            ->all();

        return [
            'title' => 'Inventory summary',
            'headings' => ['Category', 'Titles', 'Copies', 'Available copies'],
            'rows' => $rows,
        ];
    }
}
