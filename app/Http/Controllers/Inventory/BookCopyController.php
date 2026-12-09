<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\CopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteBookCopyRequest;
use App\Http\Requests\Inventory\SaveBookCopyRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Shelf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookCopyController extends Controller
{
    public function index(Book $book): View
    {
        Gate::authorize('viewAny', BookCopy::class);

        return view('inventory.copies.index', [
            'book' => $book,
            'copies' => $book->copies()
                ->with('shelf')
                ->withCount('transactions')
                ->orderBy('accession_number')
                ->paginate(15),
        ]);
    }

    public function create(Book $book): View
    {
        Gate::authorize('create', BookCopy::class);
        abort_if($book->archived_at !== null, 403);

        return view('inventory.copies.form', [
            'book' => $book,
            'copy' => new BookCopy,
            'shelves' => Shelf::query()->orderBy('code')->get(),
            'statuses' => array_filter(
                CopyStatus::cases(),
                static fn (CopyStatus $status): bool => ! in_array($status, [CopyStatus::Borrowed, CopyStatus::Lost], true),
            ),
        ]);
    }

    public function store(SaveBookCopyRequest $request, Book $book): RedirectResponse
    {
        abort_if($book->archived_at !== null, 403);

        $copy = $book->copies()->make($request->validated());
        $copy->forceFill(['status' => CopyStatus::Available])->save();

        return redirect()
            ->route('inventory.books.copies.index', $book)
            ->with('status', "Copy {$copy->accession_number} created.");
    }

    public function edit(Book $book, BookCopy $copy): View
    {
        Gate::authorize('update', $copy);

        return view('inventory.copies.form', [
            'book' => $book,
            'copy' => $copy,
            'shelves' => Shelf::query()->orderBy('code')->get(),
            'statuses' => array_filter(
                CopyStatus::cases(),
                static fn (CopyStatus $status): bool => ! in_array($status, [CopyStatus::Borrowed, CopyStatus::Lost], true),
            ),
        ]);
    }

    public function update(SaveBookCopyRequest $request, Book $book, BookCopy $copy): RedirectResponse
    {
        $data = $request->validated();
        $status = isset($data['status']) ? CopyStatus::from($data['status']) : null;
        unset($data['status']);

        $accessionNumber = DB::transaction(function () use ($copy, $data, $status): string {
            $lockedCopy = BookCopy::query()
                ->whereKey($copy->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedCopy->fill($data);

            if ($status !== null) {
                if (
                    $lockedCopy->status === CopyStatus::Borrowed
                    || $lockedCopy->status === CopyStatus::Lost
                    || $lockedCopy->transactions()->open()->exists()
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'Borrowed and lost copies cannot be changed through inventory editing.',
                    ]);
                }

                $lockedCopy->forceFill(['status' => $status]);
            }

            $lockedCopy->save();

            return $lockedCopy->accession_number;
        });

        return redirect()
            ->route('inventory.books.copies.index', $book)
            ->with('status', "Copy {$accessionNumber} updated.");
    }

    public function destroy(DeleteBookCopyRequest $request, Book $book, BookCopy $copy): RedirectResponse
    {
        DB::transaction(function () use ($copy): void {
            $lockedCopy = BookCopy::query()
                ->whereKey($copy->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCopy->transactions()->exists()) {
                throw ValidationException::withMessages([
                    'copy' => 'A copy with loan history cannot be deleted.',
                ]);
            }

            $lockedCopy->delete();
        });

        return redirect()
            ->route('inventory.books.copies.index', $book)
            ->with('status', "Copy {$copy->accession_number} deleted.");
    }
}
